<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $available = ['bn', 'en'];
        $locale = $request->query('lang');

        if (is_string($locale) && in_array($locale, $available, true)) {
            session(['locale' => $locale]);
        }

        $resolved = session('locale', config('app.locale', 'bn'));
        if (! in_array($resolved, $available, true)) {
            $resolved = 'bn';
        }

        app()->setLocale($resolved);

        return $next($request);
    }
}
