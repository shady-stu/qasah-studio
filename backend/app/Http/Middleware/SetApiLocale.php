<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = strtolower((string) $request->header('Accept-Language', ''));
        $locale = config('app.locale', 'ar');

        if (str_starts_with($header, 'en')) {
            $locale = 'en';
        } elseif (str_starts_with($header, 'ar')) {
            $locale = 'ar';
        }

        App::setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'en');

        return $next($request);
    }
}
