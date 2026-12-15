<?php

namespace Modules\Communities\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Http\Requests\StoreCommunityRequest;
use Modules\Communities\Http\Requests\UpdateCommunityRequest;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\CommunityMembership;

class CommunityController extends Controller
{
    public function index(): View
    {
        $communities = Community::with('owner')
            ->latest()
            ->paginate(10);

        return view('communities::index', compact('communities'));
    }

    public function create(): View
    {
        return view('communities::create');
    }

    public function store(StoreCommunityRequest $request): RedirectResponse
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

        return redirect()
            ->route('communities.show', $community)
            ->with('success', 'Community created successfully.');
    }


    public function show(Community $community): View
    {
        $this->authorize('view', $community);

        $community->load(['owner', 'memberships.user']);

        return view('communities::show', compact('community'));
    }

    public function edit(Community $community): View
    {
        $this->authorize('update', $community);

        return view('communities::edit', compact('community'));
    }

    public function update(
        UpdateCommunityRequest $request,
        Community $community
    ): RedirectResponse {
        $community->update($request->validated());

        return redirect()
            ->route('communities.show', $community)
            ->with('success', 'Community updated successfully.');
    }

    public function destroy(Community $community): RedirectResponse
    {
        $this->authorize('delete', $community);

        $community->delete();

        return redirect()
            ->route('communities.index')
            ->with('success', 'Community deleted successfully.');
    }
    public function join(Community $community): RedirectResponse
    {
        $user = request()->user();

        $this->authorize('join', $community);

        $community->memberships()->create([
            'user_id' => $user->getAuthIdentifier(),
            'role' => MembershipRole::MEMBER,
        ]);

        return back()->with('success', 'You joined the community successfully.');
    }

    public function leave(Community $community): RedirectResponse
    {
        $user = request()->user();

        $this->authorize('leave', $community);

        CommunityMembership::where('community_id', $community->id)
            ->where('user_id', $user->getAuthIdentifier())
            ->delete();

        return back()->with('success', 'You left the community successfully.');
    }
}
