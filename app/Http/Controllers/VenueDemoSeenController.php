<?php

namespace App\Http\Controllers;

use App\Actions\Partners\RecordDemoVisit;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The demo's beacon: the visitor's browser reports that the page has been
 * on screen, which link scanners in mail gateways don't do (spec
 * 2026-12-01-demo-opens). Signed like the demo and ending with it.
 */
class VenueDemoSeenController extends Controller
{
    public function __invoke(Request $request, Partner $partner, RecordDemoVisit $record): Response
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($partner->isVenue(), 404);

        $record->opened($request, $partner);

        return response()->noContent();
    }
}
