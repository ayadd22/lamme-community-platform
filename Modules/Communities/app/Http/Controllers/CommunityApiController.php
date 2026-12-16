<?php

namespace Modules\Communities\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Http\Requests\StoreCommunityRequest;
use Modules\Communities\Http\Requests\UpdateCommunityRequest;
use Modules\Communities\Http\Resources\CommunityResource;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\CommunityMembership;

class CommunityApiController extends Controller
{
    public function index(): JsonResponse
    {
        $communities = Community::with('owner')
            ->withCount('memberships')
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Communities retrieved successfully.',
            'data' => CommunityResource::collection($communities),
            'meta' => [
                'current_page' => $communities->currentPage(),
                'last_page' => $communities->lastPage(),
                'per_page' => $communities->perPage(),
                'total' => $communities->total(),
            ],
            'links' => [
                'first' => $communities->url(1),
                'last' => $communities->url($communities->lastPage()),
                'prev' => $communities->previousPageUrl(),
                'next' => $communities->nextPageUrl(),
            ],
        ]);
    }

    public function store(StoreCommunityRequest $request): JsonResponse
    {
        $user = $request->user();

        $community = DB::transaction(function () use ($request, $user) {
            $community = Community::create([
                ...$request->validated(),
                'owner_id' => $user->getAuthIdentifier(),
            ]);

            $community->memberships()->create([
                'user_id' => $user->getAuthIdentifier(),
                'role' => MembershipRole::ORGANIZER,
            ]);

            return $community;
        });

        $community->load('owner')->loadCount('memberships');

        return response()->json([
            'message' => 'Community created successfully.',
            'data' => new CommunityResource($community),
        ], 201);
    }

    public function show(Community $community): JsonResponse
    {
        request()->user()->can('view', $community)
            || abort(403);

        $community->load('owner')->loadCount('memberships');

        return response()->json([
            'message' => 'Community retrieved successfully.',
            'data' => new CommunityResource($community),
        ]);
    }

    public function update(
        UpdateCommunityRequest $request,
        Community $community
    ): JsonResponse {
        $community->update($request->validated());

        $community->load('owner')->loadCount('memberships');

        return response()->json([
            'message' => 'Community updated successfully.',
            'data' => new CommunityResource($community),
        ]);
    }

    public function destroy(Community $community): JsonResponse
    {
        request()->user()->can('delete', $community)
            || abort(403);

        $community->delete();

        return response()->json([
            'message' => 'Community deleted successfully.',
            'data' => null,
        ]);
    }

    public function join(Community $community): JsonResponse
    {
        $user = request()->user();

        $user->can('join', $community) || abort(403);

        $community->memberships()->create([
            'user_id' => $user->getAuthIdentifier(),
            'role' => MembershipRole::MEMBER,
        ]);

        $community->load('owner')->loadCount('memberships');

        return response()->json([
            'message' => 'You joined the community successfully.',
            'data' => new CommunityResource($community),
        ]);
    }

    public function leave(Community $community): JsonResponse
    {
        $user = request()->user();

        $user->can('leave', $community) || abort(403);

        CommunityMembership::where('community_id', $community->id)
            ->where('user_id', $user->getAuthIdentifier())
            ->delete();

        $community->load('owner')->loadCount('memberships');

        return response()->json([
            'message' => 'You left the community successfully.',
            'data' => new CommunityResource($community),
        ]);
    }
}
