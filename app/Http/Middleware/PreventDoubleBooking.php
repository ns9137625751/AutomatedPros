<?php

namespace App\Http\Middleware;

use App\Models\Booking;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventDoubleBooking
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = auth()->id();
        $ticketId = $request->route('ticket_id');

        $existingBooking = Booking::where('user_id', $userId)
            ->where('ticket_id', $ticketId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($existingBooking) {
            return response()->json([
                'message' => 'You already have an active booking for this ticket'
            ], 400);
        }

        return $next($request);
    }
}
