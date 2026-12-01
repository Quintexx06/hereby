<?php

namespace App\Http\Controllers;

use App\Models\LinkVisit;
use App\Support\DemoVisitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The beacon for plain hereby.ch links from pitch mails, «?von=<ref>»: the
 * visitor's browser reports the page after it was on screen, which mail link
 * scanners don't do (spec 2026-12-01-demo-opens). Like a demo open, the team
 * and machines don't count, and one browser session is one open.
 */
class LinkVisitController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var string $ref */
        $ref = $request->validate(['von' => ['required', 'string', 'regex:/^[a-z0-9-]{2,60}$/']])['von'];

        if (DemoVisitor::isNoise($request)) {
            return response()->noContent();
        }

        $visit = LinkVisit::query()->firstOrCreate(['ref' => $ref]);
        $key = "link_seen.{$ref}";

        if ($request->session()->has($key)) {
            $visit->forceFill(['last_opened_at' => now()])->save();

            return response()->noContent();
        }

        $request->session()->put($key, true);
        $visit->increment('opens', 1, ['first_opened_at' => $visit->first_opened_at ?? now(), 'last_opened_at' => now()]);

        return response()->noContent();
    }
}
