<?php

namespace App\Actions\Partners;

use App\Models\Partner;
use App\Support\DemoVisitor;
use Illuminate\Http\Request;

/**
 * Notes that a prospect looked at its demo, or tried the reply in it, for
 * the team's list (spec 2026-12-01-demo-opens). Only the venue's counters
 * change: no IP, no user agent, no person. The team and machines don't
 * count, and one browser session counts as one open.
 */
class RecordDemoVisit
{
    public function opened(Request $request, Partner $venue): void
    {
        if (DemoVisitor::isNoise($request)) {
            return;
        }

        $key = "demo_seen.{$venue->id}";
        $now = now();
        // The base query, so looking at a demo never changes `updated_at`.
        $query = Partner::query()->whereKey($venue->id)->toBase();

        if ($request->session()->has($key)) {
            $query->update(['demo_last_opened_at' => $now]);

            return;
        }

        $request->session()->put($key, true);
        $query->increment('demo_opens', 1, [
            'demo_first_opened_at' => $venue->demo_first_opened_at ?? $now,
            'demo_last_opened_at' => $now,
        ]);
    }

    public function replied(Request $request, Partner $venue): void
    {
        if (DemoVisitor::isNoise($request) || $venue->demo_replied_at) {
            return;
        }

        Partner::query()->whereKey($venue->id)->toBase()->update(['demo_replied_at' => now()]);
    }
}
