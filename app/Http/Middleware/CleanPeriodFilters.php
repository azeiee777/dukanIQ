<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Drops malformed filter values from the URL so a bad link shows the default view, not an error. */
class CleanPeriodFilters
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach (['date', 'type', 'category', 'start_date', 'end_date'] as $key) {
            $value = $request->query($key);

            if ($value !== null && (! is_string($value) || (str_ends_with($key, '_date') && ! $this->isDate($value)))) {
                $request->query->remove($key);
            }
        }

        return $next($request);
    }

    private function isDate(string $value): bool
    {
        return preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $value) === 1 && Carbon::hasFormat($value, 'Y-m-d');
    }
}
