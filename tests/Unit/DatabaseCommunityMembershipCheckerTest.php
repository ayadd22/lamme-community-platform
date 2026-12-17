<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Modules\Communities\Services\DatabaseCommunityMembershipChecker;
use Tests\TestCase;

class DatabaseCommunityMembershipCheckerTest extends TestCase
{
    public function test_it_returns_true_when_user_is_a_community_member(): void
    {
        DB::shouldReceive('table')
            ->once()
            ->with('community_memberships')
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('community_id', 10)
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('user_id', 5)
            ->andReturnSelf();

        DB::shouldReceive('exists')
            ->once()
            ->andReturn(true);

        $checker = new DatabaseCommunityMembershipChecker();

        $this->assertTrue($checker->isMember(10, 5));
    }

    public function test_it_returns_false_when_user_is_not_a_community_member(): void
    {
        DB::shouldReceive('table')
            ->once()
            ->with('community_memberships')
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('community_id', 10)
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('user_id', 5)
            ->andReturnSelf();

        DB::shouldReceive('exists')
            ->once()
            ->andReturn(false);

        $checker = new DatabaseCommunityMembershipChecker();

        $this->assertFalse($checker->isMember(10, 5));
    }
}
