<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class QuotaController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $data = Cache::remember("event-quota:$slug", 5, function () use ($slug) {
            $event = Event::published()->where('slug', $slug)->with('categories:id,event_id,name,quota,reserved_count,sold_count')->firstOrFail();

            return $event->categories->map(fn ($category) => [
                'category' => $category->name,
                'available' => max(0, $category->quota - $category->reserved_count - $category->sold_count),
            ])->values();
        });

        return response()->json(['event' => $slug, 'categories' => $data]);
    }
}
