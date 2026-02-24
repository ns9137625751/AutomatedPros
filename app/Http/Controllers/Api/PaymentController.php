<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Booking;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function store(Request $request, $booking_id)
    {
        $booking = Booking::findOrFail($booking_id);
        
        if ($booking->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($booking->payment) {
            return response()->json(['message' => 'Payment already exists for this booking'], 400);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0',
        ]);

        $result = $this->paymentService->processPayment($booking, $request->amount);

        return response()->json([
            'message' => 'Payment processed',
            'payment' => $result['payment'],
            'booking' => $result['booking'],
        ], 201);
    }

    public function show(Payment $payment)
    {
        $booking = $payment->booking;
        
        if ($booking->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json($payment->load('booking.ticket.event'));
    }
}
