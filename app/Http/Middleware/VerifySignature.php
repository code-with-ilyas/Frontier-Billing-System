<?php

namespace App\Http\Middleware;

use Closure;
use App\Helpers\SignatureHelper;
use App\Models\License;
use Illuminate\Http\Request;
use Carbon\Carbon;

class VerifySignature
{
    public function handle(Request $request, Closure $next)
    {
        // Read license row
        $license = License::first();

        if (! $license || ! $license->installed_at || ! $license->expires_at || ! $license->signature) {
            // No license configured – you can either abort or show system error
            return response()->view('system-error', [], 200);
        }

        $data = [
            'installed_at' => $license->installed_at->toDateTimeString(),
            'expires_at'   => $license->expires_at->toDateTimeString(),
        ];

        // Normalize APP_KEY
        $rawSecret = SignatureHelper::normalizeSecret(config('app.key'));

        if (! SignatureHelper::verify($data, $rawSecret, $license->signature)) {
            // Invalid signature – treat as technical issue, no hint to client
            return response()->view('system-error', [], 200);
        }

        // Check expiry – show friendly message instead of abort
        if (Carbon::now()->greaterThan($license->expires_at)) {
            // Return custom Blade page
            return response()->view('system-error', [], 200);
        }

        // Optionally add license info to request
        $request->attributes->set('license', $license);

        return $next($request);
    }
}
