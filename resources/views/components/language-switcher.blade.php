@php
    $languages = \App\Models\Language::getActive();
    $currentLocale = app()->getLocale();
@endphp

@if($languages->count() > 1)
<div class="flex items-center gap-2 mr-4">
    @foreach($languages as $index => $language)
        @if($index > 0)
            <span class="text-gray-300 dark:text-gray-600">|</span>
        @endif
        <a href="{{ route('language.switch', $language->code) }}"
           class="text-sm {{ $currentLocale === $language->code ? 'font-bold text-primary-600' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
            {{ strtoupper($language->code) }}
        </a>
    @endforeach
</div>
@endif
