<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The pitch links of 2026-12-01: hereby.ch/?von=<ref>, one per venue,
     * so the team sees which are still unopened (spec 2026-12-01-demo-opens).
     */
    private const PITCHED = [
        'wartegg', 'bad-horn', 'gueterhof', 'greuterhof', 'schloss-roggwil', 'uto-kulm',
        'roessli-illnau', 'hotel-walther', 'sagibeiz', 'schloss-wyl', 'habsburg', 'grossteil',
        'wilerbad', 'paxmontana', 'wyher', 'seeburg', 'waldstaetterhof', 'guetsch', 'ueberstorf',
        'petersinsel', 'oberhofen', 'baeren-langenthal', 'baeren-duerrenroth', 'weissenstein',
        'attisholz', 'safran-zunft', 'schloss-binningen', 'weiherschloss', 'schloss-rued', 'seerose',
    ];

    /**
     * Opens of plain hereby.ch links from pitch mails, by «?von=» ref.
     * Team-only, and only about the link: no IP, no person.
     */
    public function up(): void
    {
        Schema::create('link_visits', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 60)->unique();
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('first_opened_at')->nullable();
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('link_visits')->insert(array_map(
            fn (string $ref): array => ['ref' => $ref, 'created_at' => $now, 'updated_at' => $now],
            self::PITCHED,
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('link_visits');
    }
};
