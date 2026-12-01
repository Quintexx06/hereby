<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Who is looking at a venue's demo or a link from a pitch mail: the
 * prospect, or noise that must not count as an open (spec
 * 2026-12-01-demo-opens). Noise is the team itself and anything that is not
 * a person's browser: link scanners in mail gateways, bots, headless
 * browsers and HTTP libraries.
 */
class DemoVisitor
{
    /**
     * Every browser people use starts its user agent with «Mozilla/»; these
     * words mark the ones that are not a person.
     */
    private const MACHINE_WORDS = '/bot|crawl|spider|slurp|headless|phantom|selenium|puppeteer|playwright|lighthouse|preview|scanner|proofpoint|mimecast|barracuda|safelinks|urldefense|python|curl|wget|java\/|okhttp|go-http|node-fetch|axios/i';

    public static function isNoise(Request $request): bool
    {
        return $request->user()?->is_admin === true || self::isMachine((string) $request->userAgent());
    }

    public static function isMachine(string $userAgent): bool
    {
        return ! str_starts_with($userAgent, 'Mozilla/') || preg_match(self::MACHINE_WORDS, $userAgent) === 1;
    }
}
