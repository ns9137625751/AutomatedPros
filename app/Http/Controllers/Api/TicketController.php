<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Event;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function store(Request $request, $event_id)
    {
        $request->validate([
            'type' => 'required|string',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:1',
        ]);

        $event = Event::findOrFail($event_id);
        $user = auth()->user();
        
        if ($user->role !== 'admin' && $event->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $ticket = Ticket::create([
            'type' => $request->type,
            'price' => $request->price,
            'quantity' => $request->quantity,
            'event_id' => $event_id,
        ]);

        return response()->json($ticket, 201);
    }

    public function update(Request $request, Ticket $ticket)
    {
        $user = auth()->user();
        
        if ($user->role !== 'admin' && $ticket->event->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'type' => 'string',
            'price' => 'numeric|min:0',
            'quantity' => 'integer|min:1',
        ]);

        $ticket->update($request->only(['type', 'price', 'quantity']));

        return response()->json($ticket);
    }

    public function destroy(Ticket $ticket)
    {
        $user = auth()->user();
        
        if ($user->role !== 'admin' && $ticket->event->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $ticket->delete();

        return response()->json(['message' => 'Ticket deleted successfully']);
    }
}
