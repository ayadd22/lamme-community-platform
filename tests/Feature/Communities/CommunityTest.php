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
    public function test_guest_cannot_access_communities_api(): void
    {
        $response = $this->getJson('/api/v1/communities');

        $response->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_communities_api_with_pagination(): void
    {
        $owner = User::factory()->create();

        for ($i = 1; $i <= 11; $i++) {
            Community::create([
                'owner_id' => $owner->id,
                'name' => "Community {$i}",
                'slug' => "community-{$i}",
            ]);
        }

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/communities');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
                'links' => [
                    'first',
                    'last',
                    'prev',
                    'next',
                ],
            ])
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 11)
            ->assertJsonCount(10, 'data');
    }

    public function test_authenticated_user_can_view_community_details_api(): void
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'API Community',
            'slug' => 'api-community',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->getJson("/api/v1/communities/{$community->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $community->id)
            ->assertJsonPath('data.name', 'API Community')
            ->assertJsonPath('data.owner.id', $owner->id);
    }

    public function test_authenticated_user_can_create_community_through_api(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/communities', [
                'name' => 'API Developers',
                'description' => 'A community created through API.',
                'city' => 'Damascus',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'API Developers')
            ->assertJsonPath('data.slug', 'api-developers');

        $community = Community::where('slug', 'api-developers')->firstOrFail();

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::ORGANIZER->value,
        ]);
    }

    public function test_owner_can_update_community_through_api(): void
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Old API Name',
            'slug' => 'old-api-name',
        ]);

        $response = $this->actingAs($owner)
            ->putJson("/api/v1/communities/{$community->id}", [
                'name' => 'Updated API Name',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated API Name');

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Updated API Name',
        ]);
    }

    public function test_non_owner_cannot_update_community_through_api(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Protected Community',
            'slug' => 'protected-community',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/v1/communities/{$community->id}", [
                'name' => 'Hacked Name',
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('communities', [
            'id' => $community->id,
            'name' => 'Protected Community',
        ]);
    }

    public function test_owner_can_delete_community_through_api(): void
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Delete API Community',
            'slug' => 'delete-api-community',
        ]);

        $response = $this->actingAs($owner)
            ->deleteJson("/api/v1/communities/{$community->id}");

        $response
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('communities', [
            'id' => $community->id,
        ]);
    }

    public function test_user_can_join_community_through_api(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Join API Community',
            'slug' => 'join-api-community',
        ]);

        $response = $this->actingAs($user)
            ->postJson("/api/v1/communities/{$community->id}/join");

        $response
            ->assertOk()
            ->assertJsonPath('message', 'You joined the community successfully.');

        $this->assertDatabaseHas('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER->value,
        ]);
    }

    public function test_user_can_leave_community_through_api(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Leave API Community',
            'slug' => 'leave-api-community',
        ]);

        CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/v1/communities/{$community->id}/leave");

        $response
            ->assertOk()
            ->assertJsonPath('message', 'You left the community successfully.');

        $this->assertDatabaseMissing('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
        ]);
    }
    public function test_creating_community_records_audit_log(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('communities.store'), [
            'name' => 'Audited Community',
            'slug' => 'audited-community',
            'description' => 'Testing audit logging',
            'city' => 'Damascus',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'community.created',
            'auditable_type' => Community::class,
        ]);

        $auditLog = \Modules\Audit\Models\AuditLog::where(
            'action',
            'community.created'
        )->latest()->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('Audited Community', $auditLog->new_values['name']);
    }

    public function test_updating_community_records_old_and_new_values_in_audit_log(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $user->id,
            'name' => 'Original Community',
            'slug' => 'original-community',
            'description' => 'Original description',
            'city' => 'Damascus',
        ]);

        $this->actingAs($user)->put(route('communities.update', $community), [
            'name' => 'Updated Community',
            'slug' => 'updated-community',
            'description' => 'Updated description',
            'city' => 'Aleppo',
        ])->assertRedirect();

        $auditLog = \Modules\Audit\Models\AuditLog::where(
            'action',
            'community.updated'
        )->latest()->first();

        $this->assertNotNull($auditLog);
        $this->assertSame('Original Community', $auditLog->old_values['name']);
        $this->assertSame('Updated Community', $auditLog->new_values['name']);
        $this->assertSame('Damascus', $auditLog->old_values['city']);
        $this->assertSame('Aleppo', $auditLog->new_values['city']);
    }

    public function test_deleting_community_records_audit_log_before_deletion(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $user->id,
            'name' => 'Community To Delete',
            'slug' => 'community-to-delete',
            'description' => 'Deletion audit test',
            'city' => 'Damascus',
        ]);

        $communityId = $community->id;

        $this->actingAs($user)
            ->delete(route('communities.destroy', $community))
            ->assertRedirect(route('communities.index'));

        $this->assertDatabaseMissing('communities', [
            'id' => $communityId,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'auditable_type' => Community::class,
            'auditable_id' => $communityId,
            'action' => 'community.deleted',
        ]);

        $auditLog = \Modules\Audit\Models\AuditLog::where(
            'action',
            'community.deleted'
        )->latest()->first();

        $this->assertSame(
            'Community To Delete',
            $auditLog->old_values['name']
        );
    }
    public function test_leaving_community_records_audit_log(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => User::factory()->create()->id,
            'name' => 'Community To Leave',
            'slug' => 'community-to-leave',
            'description' => 'Leave audit test',
            'city' => 'Damascus',
        ]);

        $community->memberships()->create([
            'user_id' => $user->id,
            'role' => MembershipRole::MEMBER,
        ]);

        $this->actingAs($user)
            ->delete(route('communities.leave', $community))
            ->assertRedirect();

        $this->assertDatabaseMissing('community_memberships', [
            'community_id' => $community->id,
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'auditable_type' => Community::class,
            'auditable_id' => $community->id,
            'action' => 'community.left',
        ]);
    }

    public function test_joining_community_records_audit_log(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => User::factory()->create()->id,
            'name' => 'Community To Join',
            'slug' => 'community-to-join',
            'description' => 'Join audit test',
            'city' => 'Damascus',
        ]);

        $this->actingAs($user)
            ->post(route('communities.join', $community))
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'auditable_type' => Community::class,
            'auditable_id' => $community->id,
            'action' => 'community.joined',
        ]);
    }
    
}
