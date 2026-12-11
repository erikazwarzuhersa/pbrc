<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $events = Event::published()->with(['categories.phases'])->orderBy('event_at')->limit(3)->get();

        return view('home', compact('events'));
    }
}
