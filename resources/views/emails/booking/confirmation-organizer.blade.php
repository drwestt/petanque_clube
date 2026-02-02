<x-mail::message>
# {{ __('app.email_new_booking_title', [], $locale) }}

{{ __('app.email_new_booking_intro', ['guest' => $booking->customer_name], $locale) }}

<x-mail::panel>
**{{ $eventType->title }}**

📅 {{ $startAt->locale($locale)->isoFormat('dddd D MMMM YYYY') }}

🕐 {{ $startAt->format('H:i') }} - {{ $endAt->format('H:i') }} ({{ $eventType->duration }} min)

---

**{{ __('app.email_guest_info', [], $locale) }}:**

👤 {{ $booking->customer_name }}

✉️ {{ $booking->customer_email }}

@if($guestData && count($guestData) > 0)
@foreach($guestData as $key => $value)
@if($value)
• **{{ $key }}:** {{ $value }}
@endif
@endforeach
@endif
</x-mail::panel>

<x-mail::button :url="url('/app/bookings')" color="primary">
{{ __('app.email_view_bookings', [], $locale) }}
</x-mail::button>

{{ __('app.email_thanks', [], $locale) }},<br>
{{ config('app.name') }}
</x-mail::message>
