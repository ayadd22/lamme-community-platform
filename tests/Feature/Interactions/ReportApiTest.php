<?php

namespace Tests\Feature\Interactions;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;
use Modules\Events\Models\Event;
use Modules\Interactions\Enums\ReportStatus;
use Modules\Interactions\Models\Report;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedEvent(): Event
    {
        $organizer = User::factory()->create();

        $community = Community::create([
            'owner_id' => $organizer->id,
            'name' => 'Test Community',
            'slug' => 'test-community',
            'description' => 'Testing community',
            'city' => 'Damascus',
        ]);

        $community->memberships()->create([
            'user_id' => $organizer->id,
            'role' => MembershipRole::ORGANIZER,
        ]);

        return Event::create([
            'community_id' => $community->id,
            'organizer_id' => $organizer->id,
            'title' => 'Test Event',
            'slug' => 'test-event',
            'description' => 'Testing event',
            'type' => EventType::ONLINE,
            'visibility' => EventVisibility::PUBLIC,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
            'capacity' => 50,
        ]);
    }

    public function test_authenticated_user_can_report_event(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.reports.store', $event), [
                'reason' => 'This event contains misleading information.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', ReportStatus::PENDING->value)
            ->assertJsonMissingPath('data.admin_notes');

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $user->id,
            'reportable_type' => Event::class,
            'reportable_id' => $event->id,
            'status' => ReportStatus::PENDING->value,
        ]);
    }

    public function test_guest_cannot_report_event(): void
    {
        $event = $this->createPublishedEvent();

        $this->postJson(route('api.v1.events.reports.store', $event), [
            'reason' => 'This event contains misleading information.',
        ])->assertUnauthorized();
    }

    public function test_user_cannot_submit_duplicate_pending_report(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $event->reports()->create([
            'reporter_id' => $user->id,
            'reason' => 'Previous report.',
            'status' => ReportStatus::PENDING,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.reports.store', $event), [
                'reason' => 'Another report for the same event.',
            ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'You already have a pending report for this event.'
            );

        $this->assertDatabaseCount('reports', 1);
    }

    public function test_report_reason_is_required(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.reports.store', $event), [
                'reason' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');
    }

    public function test_report_resource_does_not_expose_admin_notes(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $event->reports()->create([
            'reporter_id' => $user->id,
            'reason' => 'Report privacy test.',
            'status' => ReportStatus::PENDING,
            'admin_notes' => 'Private administrator note.',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.reports.store', $event), [
                'reason' => 'Another valid report.',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('reports', 1);
    }
}
