<?php

namespace App\Enums;

enum EmailTemplateType: string
{
    case BOOKING_CONFIRMATION = 'booking_confirmation';
    case BOOKING_NOTIFICATION = 'booking_notification';
    case REMINDER_24H = 'reminder_24h';
    case REMINDER_1H = 'reminder_1h';
    case BOOKING_CANCELLED = 'booking_cancelled';
    case BOOKING_CANCELLED_ORGANIZER = 'booking_cancelled_organizer';

    public function label(): string
    {
        return match ($this) {
            self::BOOKING_CONFIRMATION => __('app.email_type_confirmation'),
            self::BOOKING_NOTIFICATION => __('app.email_type_notification'),
            self::REMINDER_24H => __('app.email_type_reminder_24h'),
            self::REMINDER_1H => __('app.email_type_reminder_1h'),
            self::BOOKING_CANCELLED => __('app.email_type_cancelled'),
            self::BOOKING_CANCELLED_ORGANIZER => __('app.email_type_cancelled_organizer'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::BOOKING_CONFIRMATION => __('app.email_type_confirmation_desc'),
            self::BOOKING_NOTIFICATION => __('app.email_type_notification_desc'),
            self::REMINDER_24H => __('app.email_type_reminder_24h_desc'),
            self::REMINDER_1H => __('app.email_type_reminder_1h_desc'),
            self::BOOKING_CANCELLED => __('app.email_type_cancelled_desc'),
            self::BOOKING_CANCELLED_ORGANIZER => __('app.email_type_cancelled_organizer_desc'),
        };
    }

    public function defaultSubject(): string
    {
        return match ($this) {
            self::BOOKING_CONFIRMATION => 'Booking confirmed: {event_title}',
            self::BOOKING_NOTIFICATION => 'New booking from {guest_name}',
            self::REMINDER_24H => 'Reminder: {event_title} tomorrow',
            self::REMINDER_1H => 'Reminder: {event_title} in 1 hour',
            self::BOOKING_CANCELLED => 'Booking cancelled: {event_title}',
            self::BOOKING_CANCELLED_ORGANIZER => 'Booking cancelled: {event_title}',
        };
    }

    public function defaultBody(): string
    {
        return match ($this) {
            self::BOOKING_CONFIRMATION => "Hello {guest_name},\n\nYour booking has been confirmed!\n\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}\n**Duration:** {duration} minutes\n\n{meeting_link}\n\n{meeting_instructions}\n\nNeed to cancel? Click here: {cancel_link}\n\nThank you,\n{organizer_name}",
            self::BOOKING_NOTIFICATION => "Hello,\n\nYou have a new booking!\n\n**Guest:** {guest_name}\n**Email:** {guest_email}\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}\n\n{guest_fields}\n\nView your bookings: {bookings_link}",
            self::REMINDER_24H => "Hello {guest_name},\n\nThis is a reminder that your appointment is tomorrow.\n\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}\n\n{meeting_link}\n\nSee you soon!\n{organizer_name}",
            self::REMINDER_1H => "Hello {guest_name},\n\nYour appointment is in 1 hour!\n\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}\n\n{meeting_link}\n\nSee you soon!\n{organizer_name}",
            self::BOOKING_CANCELLED => "Hello {guest_name},\n\nYour booking has been cancelled.\n\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}\n\nWould you like to book a new appointment? {booking_link}\n\nThank you,\n{organizer_name}",
            self::BOOKING_CANCELLED_ORGANIZER => "Hello,\n\nA booking has been cancelled.\n\n**Guest:** {guest_name}\n**Email:** {guest_email}\n**Event:** {event_title}\n**Date:** {date}\n**Time:** {time}",
        };
    }

    public static function availableVariables(): array
    {
        return [
            '{guest_name}' => __('app.var_guest_name'),
            '{guest_email}' => __('app.var_guest_email'),
            '{event_title}' => __('app.var_event_title'),
            '{date}' => __('app.var_date'),
            '{time}' => __('app.var_time'),
            '{duration}' => __('app.var_duration'),
            '{organizer_name}' => __('app.var_organizer_name'),
            '{meeting_link}' => __('app.var_meeting_link'),
            '{meeting_instructions}' => __('app.var_meeting_instructions'),
            '{cancel_link}' => __('app.var_cancel_link'),
            '{booking_link}' => __('app.var_booking_link'),
            '{bookings_link}' => __('app.var_bookings_link'),
            '{guest_fields}' => __('app.var_guest_fields'),
        ];
    }
}
