<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! ($request->isMethod('GET') || $request->isMethod('HEAD'))) {
            return $next($request);
        }

        if ($request->is('admin') || $request->is('admin/*') || $request->is('up')) {
            return $next($request);
        }

        try {
            if (! Schema::hasTable('redirects')) {
                return $next($request);
            }
        } catch (\Throwable) {
            return $next($request);
        }

        $path = Redirect::normalizePath('/'.$request->path());
        $candidates = array_values(array_unique(array_filter([
            $path,
            ltrim($path, '/'),
            $request->getRequestUri(),
            Redirect::normalizePath($request->getRequestUri()),
        ])));

        $redirect = Redirect::query()
            ->active()
            ->whereIn('from_path', $candidates)
            ->first();

        if ($redirect) {
            $target = $redirect->to_path;
            if (! str_starts_with($target, 'http')) {
                $target = url('/'.ltrim($target, '/'));
            }

            return redirect()->to($target, (int) ($redirect->status_code ?: 301));
        }

        return $next($request);
    }
}
