<x-mail::message>
{!! \Illuminate\Support\Str::markdown($body) !!}

<x-mail::subcopy>
{{ __('app.email_booked_with', ['app' => config('app.name')], $locale) }}
</x-mail::subcopy>
</x-mail::message>
