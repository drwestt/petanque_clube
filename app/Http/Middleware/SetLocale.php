<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale');

        // Si pas de locale en session, utiliser la langue par défaut
        if (! $locale) {
            $defaultLanguage = Language::getDefault();
            $locale = $defaultLanguage?->code ?? config('app.locale');
        }

        // Vérifier que la locale est active
        $activeCodes = Language::getActiveCodes();

        // Fallback to config-based supported locales if database is empty
        if (empty($activeCodes)) {
            $activeCodes = ['fr', 'en'];
        }

        if (in_array($locale, $activeCodes)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
