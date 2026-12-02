<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin') || $request->is('admin/*')) {
            return $next($request);
        }

        $available = ['bn', 'en'];
        $path = trim($request->path(), '/');
        $isBnPath = $path === 'bn' || str_starts_with($path, 'bn/');

        $queryLocale = $request->query('lang');
        if (is_string($queryLocale) && in_array($queryLocale, $available, true)) {
            if ($queryLocale === 'bn' && ! $isBnPath) {
                $target = '/bn'.($path === '' ? '' : '/'.$path);
                $query = $request->except('lang');

                return redirect()->to($target.($query === [] ? '' : '?'.http_build_query($query)));
            }

            if ($queryLocale === 'en' && $isBnPath) {
                $stripped = preg_replace('#^bn(/|$)#', '', $path) ?? '';
                $target = '/'.ltrim($stripped, '/');
                $query = $request->except('lang');

                return redirect()->to(($target === '/' ? '/' : rtrim($target, '/')).($query === [] ? '' : '?'.http_build_query($query)));
            }
        }

        $locale = $isBnPath ? 'bn' : 'en';
        session(['locale' => $locale]);
        app()->setLocale($locale);

        return $next($request);
    }
}
