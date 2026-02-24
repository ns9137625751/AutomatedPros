<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Jobs\SendBookingConfirmationJob;
use Illuminate\Console\Command;

class TestNotificationCommand extends Command
{
    protected $signature = 'test:notification {booking_id}';
    protected $description = 'Test booking confirmation notification';

    public function handle()
    {
        $bookingId = $this->argument('booking_id');
        $booking = Booking::with('user', 'ticket.event')->find($bookingId);

        if (!$booking) {
            $this->error('Booking not found!');
            return 1;
        }

        $this->info('Dispatching notification for booking #' . $booking->id);
        SendBookingConfirmationJob::dispatch($booking);
        $this->info('Notification job dispatched to queue!');
        $this->info('Run "php artisan queue:work" to process the job.');

        return 0;
    }
}
