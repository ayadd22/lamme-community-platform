<?php

namespace Modules\Communities\Policies;

use App\Models\User;
use Modules\Communities\Enums\CommunityStatus;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Models\Community;

class CommunityPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Community $community): bool
    {
        return $community->status === CommunityStatus::ACTIVE
            || $this->isMember($user, $community);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Community $community): bool
    {

        return (int) $community->owner_id === (int) $user->getAuthIdentifier()
            || $this->hasOrganizerRole($user, $community);
    }

    public function delete(User $user, Community $community): bool
    {
        return (int) $community->owner_id === (int) $user->getAuthIdentifier();
    }

    public function join(User $user, Community $community): bool
    {
        return $community->status === CommunityStatus::ACTIVE
            && ! $this->isMember($user, $community);
    }

    public function leave(User $user, Community $community): bool
    {
        return $this->isMember($user, $community)
            && (int) $community->owner_id !== (int) $user->getAuthIdentifier();
    }

    private function isMember(User $user, Community $community): bool
    {
        return $community->memberships()
            ->where('user_id', $user->getAuthIdentifier())
            ->exists();
    }

    private function hasOrganizerRole(User $user, Community $community): bool
    {
        return $community->memberships()
            ->where('user_id', $user->getAuthIdentifier())
            ->where('role', MembershipRole::ORGANIZER->value)
            ->exists();
    }
}
