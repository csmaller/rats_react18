<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The original gigs table stored a start timestamp and a city.
     * Shows now keep a date, start and end times, a venue, an optional
     * description, and one flyer.
     */
    public function up(): void
    {
        if (Schema::hasColumn('gigs', 'gig_date')) {
            return;
        }

        $existing = DB::table('gigs')->get();

        Schema::drop('gigs');

        Schema::create('gigs', function (Blueprint $table) {
            $table->id();
            $table->date('gig_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('venue');
            $table->text('description')->nullable();
            $table->string('flyer_path')->nullable();
            $table->timestamps();

            $table->index('gig_date');
        });

        foreach ($existing as $row) {
            $start = Carbon::parse($row->starts_at);

            DB::table('gigs')->insert([
                'gig_date' => $start->toDateString(),
                'starts_at' => $start->format('H:i:s'),
                'ends_at' => $start->format('H:i:s'),
                'venue' => $row->venue,
                'description' => $row->notes ?? null,
                'flyer_path' => null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gigs');

        Schema::create('gigs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('starts_at');
            $table->string('venue');
            $table->string('city');
            $table->string('region')->nullable();
            $table->string('country')->nullable();
            $table->string('ticket_url')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'starts_at']);
        });
    }
};
