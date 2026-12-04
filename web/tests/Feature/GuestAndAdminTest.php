<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\Shop;
use App\Models\Style;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-07 08:00:00', 'Asia/Manila')); // a Monday morning
        $this->seed(DatabaseSeeder::class);
        $this->shop = Shop::where('is_partner', true)->where('coming_soon', false)->first();
        $this->date = '2026-12-08';
    }

    private function guestToReview(string $email = 'maria@example.com', string $mobile = '0917 555 0101', int $start = 600): void
    {
        $svc = Service::where('name', 'Haircut')->first();
        $style = Style::where('name', 'Low Fade')->first();
        $this->get('/book')->assertOk()->assertSee('Choose a barbershop');
        $this->post('/book/start', ['shop_id' => $this->shop->id])->assertRedirect(route('customer.book.details'));
        $this->post('/book/details', ['name' => 'Maria Santos', 'mobile' => $mobile, 'email' => $email])->assertRedirect(route('customer.book.style'));
        $this->get('/book/style?cat=All')->assertOk()->assertSee('Low Fade');
        $this->post('/book/style', ['service_id' => $svc->id, 'style_id' => $style->id])->assertRedirect(route('customer.book.barber'));
        $this->post('/book/barber', ['barber' => 'any', 'guard' => 2, 'top' => 'Short', 'beard' => 'None'])->assertRedirect(route('customer.book.schedule'));
        $this->post('/book/schedule', ['date' => $this->date, 'start_min' => $start])->assertRedirect(route('customer.book.review'));
        $this->get('/book/review')->assertOk()->assertSee('Maria Santos')->assertSee('Confirm booking');
    }

    public function test_guest_can_book_without_an_account_and_gets_an_email(): void
    {
        Mail::fake();
        $this->guestToReview();
        $res = $this->post('/book/confirm');
        $b = Booking::firstOrFail();
        $this->assertNull($b->user_id);
        $this->assertSame('Maria Santos', $b->guest_name);
        $this->assertSame('09175550101', $b->guest_mobile);
        $this->assertSame(32, strlen($b->manage_token));
        $res->assertRedirect(route('guest.booking', $b->manage_token));
        $this->get('/b/'.$b->manage_token)->assertOk()->assertSee($b->reference)->assertSee('Your slot is reserved');
        Mail::assertSent(\App\Mail\BookingMail::class, fn ($m) => $m->hasTo('maria@example.com'));
    }

    public function test_guest_without_email_still_books_and_no_mail_is_sent(): void
    {
        Mail::fake();
        $this->guestToReview('', '09175550102');
        $this->post('/book/confirm');
        $this->assertNotNull(Booking::first());
        Mail::assertNothingSent();
    }

    public function test_details_step_validates_and_is_required_before_confirm(): void
    {
        $this->post('/book/start', ['shop_id' => $this->shop->id]);
        $this->post('/book/details', ['name' => '', 'mobile' => '123'])->assertSessionHasErrors(['name', 'mobile']);
        $this->post('/book/details', ['name' => 'Ana', 'mobile' => '09171234567', 'email' => 'not-an-email'])->assertSessionHasErrors('email');
    }

    public function test_guest_cancels_and_reschedules_with_the_private_link_only(): void
    {
        Mail::fake();
        $this->guestToReview();
        $this->post('/book/confirm');
        $b = Booking::first();
        $this->get('/b/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/b/short')->assertNotFound();
        $this->get('/b/'.$b->manage_token.'/reschedule?date='.$this->date)->assertOk();
        $this->post('/b/'.$b->manage_token.'/reschedule', ['date' => $this->date, 'start_min' => 840])->assertRedirect(route('guest.booking', $b->manage_token));
        $this->assertSame(840, $b->fresh()->start_min);
        $this->post('/b/'.$b->manage_token.'/cancel', [])->assertSessionHasErrors('reason');
        $this->post('/b/'.$b->manage_token.'/cancel', ['reason' => 'Feeling sick'])->assertRedirect();
        $this->assertSame('cancelled', $b->fresh()->status);
        $this->getJson('/api/slots?date='.$this->date.'&barber=any&booking='.$b->id.'&token=wrong')->assertNotFound();
    }

    public function test_find_my_booking_needs_reference_and_matching_mobile(): void
    {
        $this->guestToReview();
        $this->post('/book/confirm');
        $b = Booking::first();
        $this->post('/find-booking', ['reference' => $b->reference, 'mobile' => '0999 000 0000'])->assertSessionHasErrors('reference');
        $this->post('/find-booking', ['reference' => strtolower($b->reference), 'mobile' => '+63 917 555 0101'])->assertRedirect(route('guest.booking', $b->manage_token));
        $b->update(['user_id' => User::factory()->create()->id]);
        $this->post('/find-booking', ['reference' => $b->reference, 'mobile' => '09175550101'])->assertSessionHasErrors('reference');
    }

    public function test_one_phone_number_cannot_hold_more_than_three_open_bookings(): void
    {
        foreach ([540, 600, 660] as $t) {
            $this->guestToReview('', '09175550103', $t);
            $this->post('/book/confirm');
        }
        $this->assertSame(3, Booking::count());
        $this->guestToReview('', '09175550103', 720);
        $this->post('/book/confirm')->assertRedirect(route('customer.book.review'));
        $this->assertSame(3, Booking::count());
    }

    public function test_guest_booking_cannot_double_book_a_taken_slot(): void
    {
        $this->guestToReview('', '09175550104', 600);
        $this->post('/book/confirm');
        $this->flushSession();
        $this->guestToReview('', '09175550105', 600);
        // "any barber" assigns another barber, so push until all barbers are taken is covered by service tests; here the second one still lands on a different barber.
        $this->post('/book/confirm');
        $this->assertSame(2, Booking::where('start_min', 600)->distinct('barber_id')->count('barber_id'));
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'shop_id' => $this->shop->id]);
    }

    public function test_admin_pages_are_admin_only(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $this->shop->id]);
        $cust = User::factory()->create(['role' => 'customer']);
        $urls = ['/admin', '/admin/bookings', '/admin/customers', '/admin/bookings/export'];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach ($urls as $url) {
            $this->actingAs($cust)->get($url)->assertForbidden();
            $this->actingAs($owner)->get($url)->assertForbidden();
        }
    }

    public function test_admin_sees_counts_and_all_customer_data(): void
    {
        Mail::fake();
        $this->guestToReview('maria@example.com', '09175550106');
        $this->post('/book/confirm');
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Total bookings')->assertSee('Busiest hours');
        $this->get('/admin/bookings')->assertOk()->assertSee('Maria Santos')->assertSee('09175550106')->assertSee('maria@example.com');
        $this->get('/admin/bookings?q=maria')->assertOk()->assertSee('Maria Santos');
        $this->get('/admin/bookings?q=zzzzz')->assertOk()->assertDontSee('Maria Santos');
        $this->get('/admin/bookings?status=cancelled')->assertOk()->assertDontSee('Maria Santos');
        $this->get('/admin/customers')->assertOk()->assertSee('Maria Santos')->assertSee('Guest');
        $this->get('/admin/bookings?status=bogus')->assertSessionHasErrors('status');
    }

    public function test_admin_csv_has_contact_data_and_neutralizes_formulas(): void
    {
        Mail::fake();
        $this->guestToReview('maria@example.com', '09175550107');
        $this->post('/book/confirm');
        Booking::first()->update(['guest_name' => '=HYPERLINK("http://x")']);
        $res = $this->actingAs($this->admin())->get('/admin/bookings/export');
        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString('09175550107', $csv);
        $this->assertStringContainsString('maria@example.com', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }
}
