<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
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
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            // A client that has invoices cannot be deleted: the accounting history must stay.
            $table->foreignIdFor(Client::class)->constrained()->restrictOnDelete();
            $table->string('number');
            $table->string('status')->default('draft');
            $table->date('issued_on');
            $table->date('due_on');
            // Money is stored in cents.
            $table->unsignedBigInteger('subtotal');
            // In percent, copied when the invoice is created.
            $table->unsignedTinyInteger('tax_rate');
            $table->unsignedBigInteger('tax');
            $table->unsignedBigInteger('total');
            $table->timestamps();

            // Each user has their own series of numbers.
            $table->unique(['user_id', 'number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
