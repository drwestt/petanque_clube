<?php

namespace App\Jobs;

use App\Mail\BookingReminder;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendBookingReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $now = now();

        // Send 24h reminders
        $this->send24hReminders($now);

        // Send 1h reminders
        $this->send1hReminders($now);
    }

    /**
     * Send reminders for bookings starting in ~24 hours.
     */
    protected function send24hReminders($now): void
    {
        // Get bookings starting between 23h30 and 24h30 from now
        $bookings = Booking::where('status', 'confirmed')
            ->where('reminder_24h_sent', false)
            ->whereBetween('start_at', [
                $now->copy()->addHours(23)->addMinutes(30),
                $now->copy()->addHours(24)->addMinutes(30),
            ])
            ->whereHas('eventType', function ($query) {
                $query->where('notify_guest', true);
            })
            ->with('eventType.user')
            ->get();

        foreach ($bookings as $booking) {
            $eventType = $booking->eventType;
            $organizer = $eventType->user;

            // Only send if organizer has email notifications feature
            if (! $organizer->hasFeature('email_notifications')) {
                continue;
            }

            try {
                Mail::to($booking->customer_email)->send(
                    new BookingReminder($booking, '24h', app()->getLocale())
                );

                $booking->update(['reminder_24h_sent' => true]);

                Log::info("24h reminder sent for booking #{$booking->id}");
            } catch (\Exception $e) {
                Log::error("Failed to send 24h reminder for booking #{$booking->id}: ".$e->getMessage());
            }
        }
    }

    /**
     * Send reminders for bookings starting in ~1 hour.
     */
    protected function send1hReminders($now): void
    {
        // Get bookings starting between 45min and 75min from now
        $bookings = Booking::where('status', 'confirmed')
            ->where('reminder_1h_sent', false)
            ->whereBetween('start_at', [
                $now->copy()->addMinutes(45),
                $now->copy()->addMinutes(75),
            ])
            ->whereHas('eventType', function ($query) {
                $query->where('notify_guest', true);
            })
            ->with('eventType.user')
            ->get();

        foreach ($bookings as $booking) {
            $eventType = $booking->eventType;
            $organizer = $eventType->user;

            // Only send if organizer has email notifications feature
            if (! $organizer->hasFeature('email_notifications')) {
                continue;
            }

            try {
                Mail::to($booking->customer_email)->send(
                    new BookingReminder($booking, '1h', app()->getLocale())
                );

                $booking->update(['reminder_1h_sent' => true]);

                Log::info("1h reminder sent for booking #{$booking->id}");
            } catch (\Exception $e) {
                Log::error("Failed to send 1h reminder for booking #{$booking->id}: ".$e->getMessage());
            }
        }
    }
}
