<?php

namespace Modules\Interactions\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Events\Models\Event;
use Modules\Interactions\Http\Resources\CommentResource;

class CommentApiController extends Controller
{
    public function index(Event $event): JsonResponse
    {
        abort_unless(
            $event->status->value === 'published',
            404
        );

        $comments = $event->comments()
            ->with('user')
            ->latest()
            ->paginate(15);

        return response()->json([
            'message' => 'Comments retrieved successfully.',
            'data' => CommentResource::collection($comments),
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page' => $comments->lastPage(),
                'per_page' => $comments->perPage(),
                'total' => $comments->total(),
            ],
            'links' => [
                'first' => $comments->url(1),
                'last' => $comments->url($comments->lastPage()),
                'prev' => $comments->previousPageUrl(),
                'next' => $comments->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request, Event $event): JsonResponse
    {
        abort_unless(
            $event->status->value === 'published',
            404
        );

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $comment = $event->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        $comment->load('user');

        return response()->json([
            'message' => 'Comment created successfully.',
            'data' => new CommentResource($comment),
        ], 201);
    }

    public function destroy(Request $request, Event $event, int $commentId): JsonResponse
    {
        $comment = $event->comments()->findOrFail($commentId);

        abort_unless(
            $comment->user_id === $request->user()->id
                || $event->organizer_id === $request->user()->id,
            403
        );

        $comment->delete();

        return response()->json([
            'message' => 'Comment deleted successfully.',
            'data' => null,
        ]);
    }
}
