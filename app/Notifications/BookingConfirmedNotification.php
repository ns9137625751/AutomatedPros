<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $booking;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->booking->ticket;
        $event = $ticket->event;

        return (new MailMessage)
            ->subject('Booking Confirmed - ' . $event->title)
            ->line('Your booking has been confirmed!')
            ->line('Event: ' . $event->title)
            ->line('Ticket Type: ' . $ticket->type)
            ->line('Quantity: ' . $this->booking->quantity)
            ->line('Total Amount: $' . ($ticket->price * $this->booking->quantity))
            ->line('Event Date: ' . $event->date->format('F j, Y g:i A'))
            ->line('Location: ' . $event->location)
            ->line('Thank you for your booking!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'event_title' => $this->booking->ticket->event->title,
            'status' => $this->booking->status,
        ];
    }
}
