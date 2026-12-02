<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Clears per-page choices saved before the 20-per-page default, once per session.
 */
class ResetStoredTablePageSize
{
    public const VERSION = 2;

    public const SESSION_KEY = 'admin.table_page_size_version';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();

        if ($session->get(self::SESSION_KEY) !== self::VERSION) {
            $tables = $session->get('filament.tables', []);

            if (is_array($tables)) {
                foreach (array_keys($tables) as $tableKey) {
                    $session->forget("filament.tables.{$tableKey}.per_page");
                }
            }

            $session->put(self::SESSION_KEY, self::VERSION);
        }

        return $next($request);
    }
}
