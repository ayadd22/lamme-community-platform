<?php

namespace Modules\Shared\Contracts;

interface CommunityMembershipCheckerInterface
{
    public function isMember(int $communityId, int $userId): bool;
}
