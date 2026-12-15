<?php

namespace Tests\Feature\Communities;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\CommunityMembership;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_community_and_become_organizer(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('communities.store'), [
            'name' => 'Laravel Developers',
            'description' => 'A Laravel community.',
            'city' => 'Damascus',
        ]);

        $community = Community::where('name', 'Laravel Developers')->first();

        $response->assertRedirect(route('communities.show', $community));

        $this->assertDatabaseHas('communities', [
            'owner_id' => $user->id,
            'name' => 'Laravel Developers',
            'slug' => 'laravel-developers',
        ]);

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::ORGANIZER->value,
        ]);
    }

    public function test_user_can_join_active_community(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Developers Community',
            'slug' => 'developers-community',
        ]);

        $response = $this->actingAs($user)->post(
            route('communities.join', $community)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER->value,
        ]);
    }

    public function test_user_can_leave_community(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Developers Community',
            'slug' => 'developers-community',
        ]);

        CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER,
        ]);

        $response = $this->actingAs($user)->delete(
            route('communities.leave', $community)
        );

        $response->assertRedirect();

        $this->assertDatabaseMissing('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_owner_can_update_community(): void
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Old Name',
            'slug' => 'old-name',
        ]);

        $response = $this->actingAs($owner)->put(
            route('communities.update', $community),
            [
                'name' => 'New Name',
            ]
        );

        $response->assertRedirect(route('communities.show', $community));

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'New Name',
        ]);
    }

    public function test_owner_can_delete_community(): void
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Community',
            'slug' => 'community',
        ]);

        $response = $this->actingAs($owner)->delete(
            route('communities.destroy', $community)
        );

        $response->assertRedirect(route('communities.index'));

        $this->assertDatabaseMissing('communities', [
            'id' => $community->id,
        ]);
    }

}
