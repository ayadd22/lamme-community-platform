<?php

namespace Modules\Communities\Services;

use Illuminate\Support\Facades\DB;
use Modules\Shared\Contracts\CommunityMembershipCheckerInterface;

class DatabaseCommunityMembershipChecker implements CommunityMembershipCheckerInterface
{
    public function isMember(int $communityId, int $userId): bool
    {
        return DB::table('community_memberships')
            ->where('community_id', $communityId)
            ->where('user_id', $userId)
            ->exists();
    }
}
