<?php

namespace App\Http\Controllers;

use App\Models\Language;
use Illuminate\Http\Request;

class LanguageController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        // Get active codes from database
        $activeCodes = Language::getActiveCodes();

        // Fallback to config-based supported locales if database is empty
        if (empty($activeCodes)) {
            $activeCodes = ['fr', 'en'];
        }

        if (in_array($locale, $activeCodes)) {
            session(['locale' => $locale]);
        }

        return redirect()->back();
    }
}
