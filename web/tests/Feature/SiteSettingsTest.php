<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $role = 'owner'): User
    {
        $shop = Shop::create(['name' => 'S', 'slug' => 's', 'area' => 'Tanza', 'is_partner' => true, 'open_time' => '09:00', 'close_time' => '19:00']);

        return User::factory()->create(['role' => $role, 'shop_id' => $shop->id]);
    }

    public function test_default_theme_is_brutal_and_visitors_get_no_switch(): void
    {
        $this->get('/')->assertOk()->assertSee('data-theme="brutal"', false)->assertDontSee('data-theme-set', false);
        $this->get('/login')->assertDontSee('data-theme-set', false);
    }

    public function test_owner_changes_theme_for_everyone(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->put('/owner/settings', ['theme' => 'claude'])->assertSessionHas('toast');
        auth()->logout();
        $this->get('/')->assertSee('data-theme="claude"', false);
    }

    public function test_invalid_theme_is_rejected(): void
    {
        $this->actingAs($this->owner())->put('/owner/settings', ['theme' => 'neon'])->assertSessionHasErrors('theme');
    }

    public function test_customer_cannot_open_settings(): void
    {
        $c = User::factory()->create(['role' => 'customer']);
        $this->actingAs($c)->get('/owner/settings')->assertForbidden();
        $this->actingAs($c)->put('/owner/settings', ['theme' => 'clay'])->assertForbidden();
        $this->actingAs($c)->get('/admin/settings')->assertForbidden();
    }

    public function test_owner_cannot_open_admin_settings_but_admin_can_open_both(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get('/admin/settings')->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin', 'shop_id' => $owner->shop_id]);
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/owner/queue')->assertOk();
        $this->actingAs($admin)->put('/admin/settings', ['theme' => 'clay', 'name' => 'New Name', 'area' => 'Tanza', 'address' => 'Poblacion'])->assertSessionHas('toast');
        $this->assertDatabaseHas('shops', ['id' => $owner->shop_id, 'name' => 'New Name']);
    }

    public function test_make_admin_command(): void
    {
        $owner = $this->owner();
        $this->artisan('user:make-admin', ['email' => $owner->email])->assertSuccessful();
        $this->assertSame('admin', $owner->fresh()->role);
        $this->artisan('user:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }
}
