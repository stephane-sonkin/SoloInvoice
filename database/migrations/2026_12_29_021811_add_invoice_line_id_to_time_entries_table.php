<?php

declare(strict_types=1);

use App\Models\InvoiceLine;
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
        Schema::table('time_entries', function (Blueprint $table): void {
            // null = not invoiced yet. Deleting the line (with its draft invoice) makes the time billable again.
            $table->foreignIdFor(InvoiceLine::class)->nullable()->after('project_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drops the foreign key first: MySQL refuses to drop a column that still has one.
        Schema::table('time_entries', function (Blueprint $table): void {
            $table->dropConstrainedForeignIdFor(InvoiceLine::class);
        });
    }
};
