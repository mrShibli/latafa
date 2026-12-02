<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin') || $request->is('admin/*') || $request->is('up')) {
            return $next($request);
        }

        $maintenance = (bool) Setting::getValue('general', 'maintenance', false);

        if ($maintenance) {
            $user = Auth::user();
            $isStaff = $user instanceof User
                && $user->canAccessPanel(Filament::getPanel('admin'));

            if (! $isStaff) {
                return response()->view('pages.maintenance', [
                    'brand' => Setting::getValue('general', 'brand_name', 'Latafa'),
                    'email' => Setting::getValue('general', 'email', 'hello@latafa.com'),
                ], 503);
            }
        }

        return $next($request);
    }
}
