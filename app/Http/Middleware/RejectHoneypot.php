<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bots fill the hidden "website" field; humans never see it. Pretend success so bots do not retry.
 */
class RejectHoneypot
{
    public function handle(Request $request, Closure $next): Response
    {
        if (filled($request->input('website'))) {
            return back()->with('status', __('Thank you. Our team will reply soon.'));
        }

        return $next($request);
    }
}
