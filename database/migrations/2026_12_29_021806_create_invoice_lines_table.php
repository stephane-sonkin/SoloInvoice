<?php

declare(strict_types=1);

use App\Models\Invoice;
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
        Schema::create('invoice_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Invoice::class)->constrained()->cascadeOnDelete();
            // The date of the work, copied from the time entry. null = a line that does not come from logged time.
            $table->date('worked_on')->nullable();
            $table->string('description');
            // Hours or units, e.g. 0.83.
            $table->decimal('quantity', 8, 2);
            // Money is stored in cents.
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('amount');
            $table->unsignedInteger('position');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
