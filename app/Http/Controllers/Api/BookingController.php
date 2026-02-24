<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function store(Request $request, $ticket_id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $ticket = Ticket::findOrFail($ticket_id);
        
        if ($ticket->quantity < $request->quantity) {
            return response()->json(['message' => 'Not enough tickets available'], 400);
        }

        $booking = Booking::create([
            'user_id' => auth()->id(),
            'ticket_id' => $ticket_id,
            'quantity' => $request->quantity,
            'status' => 'pending',
        ]);

        $ticket->decrement('quantity', $request->quantity);

        return response()->json($booking->load('ticket.event'), 201);
    }

    public function index()
    {
        $bookings = Booking::where('user_id', auth()->id())
            ->with('ticket.event', 'payment')
            ->get();
        
        return response()->json($bookings);
    }

    public function cancel(Booking $booking)
    {
        if ($booking->user_id !== auth()->id()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($booking->status === 'cancelled') {
            return response()->json(['message' => 'Booking already cancelled'], 400);
        }

        $booking->update(['status' => 'cancelled']);
        $booking->ticket->increment('quantity', $booking->quantity);

        return response()->json(['message' => 'Booking cancelled successfully', 'booking' => $booking]);
    }
}
