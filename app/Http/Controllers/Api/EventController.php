<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $cacheKey = 'events_' . md5(json_encode($request->all()));
        
        $events = Cache::remember($cacheKey, 3600, function () use ($request) {
            $query = Event::with('tickets')
                ->searchByTitle($request->search)
                ->filterByDate($request->date);
            
            if ($request->has('location')) {
                $query->where('location', 'like', "%{$request->location}%");
            }
            
            return $query->paginate($request->get('per_page', 15));
        });
        
        return response()->json($events);
    }

    public function show(Event $event)
    {
        return response()->json($event->load('tickets', 'creator'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'date' => 'required|date',
            'location' => 'required|string',
        ]);

        $event = Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'date' => $request->date,
            'location' => $request->location,
            'created_by' => auth()->id(),
        ]);

        // Clear events cache
        Cache::flush();

        return response()->json($event, 201);
    }

    public function update(Request $request, Event $event)
    {
        $user = auth()->user();
        
        if ($user->role !== 'admin' && $event->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'title' => 'string|max:255',
            'description' => 'string',
            'date' => 'date',
            'location' => 'string',
        ]);

        $event->update($request->only(['title', 'description', 'date', 'location']));

        // Clear events cache
        Cache::flush();

        return response()->json($event);
    }

    public function destroy(Event $event)
    {
        $user = auth()->user();
        
        if ($user->role !== 'admin' && $event->created_by !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $event->delete();

        // Clear events cache
        Cache::flush();

        return response()->json(['message' => 'Event deleted successfully']);
    }
}
