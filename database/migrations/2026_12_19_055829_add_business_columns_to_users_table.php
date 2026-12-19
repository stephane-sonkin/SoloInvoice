<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('business_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('tax_number')->nullable();
            // Money is stored in cents (1500 = $15.00) to avoid decimal rounding errors.
            $table->unsignedInteger('default_hourly_rate')->nullable();
            $table->unsignedSmallInteger('default_payment_days')->default(30);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'business_name',
                'address',
                'phone',
                'tax_number',
                'default_hourly_rate',
                'default_payment_days',
            ]);
        });
    }
};
