<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/** Only devices on the office network may use the app. */
class OfficeNetworkOnly
{
    public const MESSAGE = 'Please connect to the office Wi-Fi and try again.';

    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) $request->ip();
        $cidrs = config('checkin.office_cidrs', []);

        if ($ip === '' || ! IpUtils::checkIp($ip, $cidrs)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => 'not_office_network', 'message' => self::MESSAGE.' (Your address: '.$ip.')', 'ip' => $ip], 403);
            }

            return response()->view('not-office', ['ip' => $ip], 403);
        }

        return $next($request);
    }
}
