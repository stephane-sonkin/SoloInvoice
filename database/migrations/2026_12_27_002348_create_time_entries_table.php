<?php

declare(strict_types=1);

use App\Models\Project;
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
        Schema::create('time_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            // A project that has logged time cannot be deleted (the database refuses it),
            // so worked hours never disappear by accident.
            $table->foreignIdFor(Project::class)->constrained()->restrictOnDelete();
            $table->date('worked_on');
            // The duration, in minutes.
            $table->unsignedInteger('minutes');
            $table->string('description');
            $table->boolean('billable')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
