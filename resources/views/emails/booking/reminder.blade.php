<x-mail::message>
# {{ $reminderType === '1h' ? __('app.email_reminder_1h_title', [], $locale) : __('app.email_reminder_24h_title', [], $locale) }}

{{ __('app.email_reminder_intro', ['organizer' => $organizer->name], $locale) }}

<x-mail::panel>
**{{ $eventType->title }}**

📅 {{ $startAt->locale($locale)->isoFormat('dddd D MMMM YYYY') }}

🕐 {{ $startAt->format('H:i') }} - {{ $endAt->format('H:i') }} ({{ $eventType->duration }} min)

@if($eventType->location_type === 'manual' && $eventType->location_address)
📍 {{ $eventType->location_address }}
@endif
</x-mail::panel>

@if($meetingLink)
<x-mail::button :url="$meetingLink" color="primary">
{{ __('app.email_join_meeting', [], $locale) }}
</x-mail::button>
@endif

@if($eventType->meeting_instructions)
**{{ __('app.email_instructions', [], $locale) }}:**
{{ $eventType->meeting_instructions }}
@endif

---

@if($cancellationUrl && $eventType->allow_cancellation)
{{ __('app.email_need_to_cancel', [], $locale) }}

<x-mail::button :url="$cancellationUrl" color="red">
{{ __('app.email_cancel_booking', [], $locale) }}
</x-mail::button>
@endif

{{ __('app.email_see_you_soon', [], $locale) }},<br>
{{ $organizer->name }}

<x-mail::subcopy>
{{ __('app.email_booked_with', ['app' => config('app.name')], $locale) }}
</x-mail::subcopy>
</x-mail::message>
