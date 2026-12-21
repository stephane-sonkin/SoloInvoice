<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add the column as nullable so existing rows stay valid for now.
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('name');
        });

        // 2. Fill the slug of every existing client, one user at a time, oldest first.
        //    The rules are the same as App\Actions\GenerateClientSlug (copied here on
        //    purpose: a migration must keep working even if the application code changes).
        /** @var array<int, array<string, true>> $taken Slugs already used, per user. */
        $taken = [];

        $clients = DB::table('clients')->orderBy('user_id')->orderBy('id')->get(['id', 'user_id', 'name']);

        foreach ($clients as $client) {
            $userId = (int) $client->user_id;

            $base = rtrim(substr(Str::slug((string) $client->name), 0, 200), '-');

            if ($base === '') {
                $base = 'client';
            }

            $slug = $base;
            $number = 2;

            while (isset($taken[$userId][$slug])) {
                $slug = $base.'-'.$number;
                $number++;
            }

            $taken[$userId][$slug] = true;

            // DB::table()->update() does not touch updated_at.
            DB::table('clients')->where('id', $client->id)->update(['slug' => $slug]);
        }

        // 3. Now that every row has a slug: make it required and unique per user.
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('slug')->nullable(false)->change();
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->unique(['user_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // MySQL may use the unique index to serve the user_id foreign key,
        // so give the foreign key its own plain index before dropping the unique one.
        Schema::table('clients', function (Blueprint $table): void {
            $table->index('user_id');
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'slug']);
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn('slug');
        });
    }
};
