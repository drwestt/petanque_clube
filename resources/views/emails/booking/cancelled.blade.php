<x-mail::message>
# {{ __('app.email_booking_cancelled', [], $locale) }}

@if($isForOrganizer)
{{ __('app.email_cancelled_organizer_intro', ['guest' => $booking->customer_name], $locale) }}
@else
{{ __('app.email_cancelled_guest_intro', ['organizer' => $organizer->name], $locale) }}
@endif

<x-mail::panel>
**{{ $eventType->title }}**

📅 {{ $startAt->locale($locale)->isoFormat('dddd D MMMM YYYY') }}

🕐 {{ $startAt->format('H:i') }} - {{ $endAt->format('H:i') }}

@if($isForOrganizer)
---
**{{ __('app.email_guest_info', [], $locale) }}:**

👤 {{ $booking->customer_name }}

✉️ {{ $booking->customer_email }}
@endif
</x-mail::panel>

@if(!$isForOrganizer && $eventType->allow_cancellation)
{{ __('app.email_rebook_message', [], $locale) }}

<x-mail::button :url="$rebookUrl" color="primary">
{{ __('app.email_book_again', [], $locale) }}
</x-mail::button>
@endif

{{ __('app.email_thanks', [], $locale) }},<br>
@if($isForOrganizer)
{{ config('app.name') }}
@else
{{ $organizer->name }}
@endif
</x-mail::message>
