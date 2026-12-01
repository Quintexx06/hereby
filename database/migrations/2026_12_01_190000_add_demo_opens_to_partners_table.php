<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether a prospect venue looked at its demo (spec 2026-12-01-demo-opens).
     * Team-only, and only about the venue: no IP, no person.
     */
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->unsignedInteger('demo_opens')->default(0)->after('pitch_note');
            $table->timestamp('demo_first_opened_at')->nullable()->after('demo_opens');
            $table->timestamp('demo_last_opened_at')->nullable()->after('demo_first_opened_at');
            $table->timestamp('demo_replied_at')->nullable()->after('demo_last_opened_at');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['demo_opens', 'demo_first_opened_at', 'demo_last_opened_at', 'demo_replied_at']);
        });
    }
};
