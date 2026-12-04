<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->string('guest_mobile', 20)->nullable()->after('guest_name');
            $t->string('guest_email')->nullable()->after('guest_mobile');
            $t->string('manage_token', 40)->nullable()->unique()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropUnique(['manage_token']);
            $t->dropColumn(['guest_mobile', 'guest_email', 'manage_token']);
        });
    }
};
