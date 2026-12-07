<?php

namespace App\Http\Middleware;

use App\Models\StoreSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the shopper's selected UI locale (or configured store default) from session/settings.
 */
class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = StoreSetting::getValue('default_locale', 'en');
        $locale = $request->session()->get('locale', $defaultLocale);
        if (in_array($locale, ['en', 'bn'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
