<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('api/*')) {
            $allowedLocales = ['en', 'ar'];
            $locale = $request->header('Accept-Language', 'en');
            $locale = mb_substr($locale, 0, 2);
            if (! in_array($locale, $allowedLocales)) {
                $locale = 'en';
            }
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
