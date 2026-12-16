<?php

namespace Modules\Interactions\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Events\Models\Event;
use Modules\Interactions\Http\Resources\ReportResource;
use Modules\Interactions\Models\Report;
use Modules\Interactions\Enums\ReportStatus;

class ReportApiController extends Controller
{
    public function store(Request $request, Event $event): JsonResponse
    {
        abort_unless(
            $event->status->value === 'published',
            404
        );

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        $existingReport = $event->reports()
            ->where('reporter_id', $request->user()->id)
            ->where('status', ReportStatus::PENDING->value)
            ->exists();

        if ($existingReport) {
            return response()->json([
                'message' => 'You already have a pending report for this event.',
                'data' => null,
            ], 422);
        }

        $report = $event->reports()->create([
            'reporter_id' => $request->user()->id,
            'reason' => $validated['reason'],
            'status' => ReportStatus::PENDING,
        ]);

        $report->load('reporter');

        return response()->json([
            'message' => 'Report submitted successfully.',
            'data' => new ReportResource($report),
        ], 201);
    }
}