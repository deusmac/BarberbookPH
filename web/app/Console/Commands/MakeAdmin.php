<?php

namespace App\Console\Commands;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'user:make-admin {email}';

    protected $description = 'Give an existing account the admin role (admin settings plus the owner area)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No account with that email. Register or seed it first.');

            return self::FAILURE;
        }
        $user->forceFill(['role' => 'admin', 'shop_id' => $user->shop_id ?? Shop::where('is_partner', true)->value('id')])->save();
        $this->info($user->email.' is now an admin.');

        return self::SUCCESS;
    }
}
