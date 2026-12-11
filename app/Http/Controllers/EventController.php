<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::published()
            ->with(['categories.phases'])
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('month'), fn ($query) => $query->whereMonth('event_at', (int) $request->input('month')))
            ->when($request->filled('distance'), fn ($query) => $query->whereHas('categories', fn ($q) => $q->where('name', $request->string('distance'))))
            ->when($request->input('status') === 'upcoming', fn ($query) => $query->where('event_at', '>=', now()))
            ->when($request->input('status') === 'archive', fn ($query) => $query->where('event_at', '<', now()))
            ->orderBy('event_at')
            ->paginate(12)
            ->withQueryString();
        $cities = Event::published()->select('city')->distinct()->orderBy('city')->pluck('city');

        return view('events.index', compact('events', 'cities'));
    }

    public function show(string $slug): View
    {
        $event = Event::published()->where('slug', $slug)->with(['categories.phases', 'faqs', 'sponsors', 'agendaItems', 'galleryImages'])->firstOrFail();

        return view('events.show', compact('event'));
    }
}
