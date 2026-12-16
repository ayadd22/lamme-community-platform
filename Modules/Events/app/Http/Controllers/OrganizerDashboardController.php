<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Events\Models\Event;

class OrganizerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::query()
            ->where('organizer_id', $request->user()->id)
            ->with(['community', 'category'])
            ->latest('created_at')
            ->paginate(12);

        return view('events::organizer.dashboard', compact('events'));
    }
}
