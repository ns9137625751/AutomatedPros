<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Booking;
use App\Jobs\SendBookingConfirmationJob;

class PaymentService
{
    public function processPayment(Booking $booking, float $amount): array
    {
        // Simulate payment processing with random success/failure
        $status = fake()->randomElement(['success', 'success', 'success', 'failed']);

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'status' => $status,
        ]);

        if ($status === 'success') {
            $booking->update(['status' => 'confirmed']);
            
            // Dispatch notification job to queue
            SendBookingConfirmationJob::dispatch($booking);
        }

        return [
            'success' => $status === 'success',
            'payment' => $payment,
            'booking' => $booking->fresh(),
        ];
    }

    public function refundPayment(Payment $payment): bool
    {
        if ($payment->status !== 'success') {
            return false;
        }

        $payment->update(['status' => 'refunded']);
        
        return true;
    }
}
