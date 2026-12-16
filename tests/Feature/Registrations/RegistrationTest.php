<?php

namespace Tests\Feature\Registrations;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Registrations\Services\RegistrationService;
use Modules\Shared\Contracts\EventPublisherInterface;
use Tests\TestCase;
use Modules\Communities\Models\Community;
use Modules\Registrations\Models\Registration;
use Illuminate\Http\Request;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Event $event;
    private Community $community;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->community = Community::create([
            'owner_id' => $this->user->id,
            'name' => 'Test Community',
            'slug' => 'test-community',
            'description' => 'Registration test community',
            'city' => 'Damascus',
        ]);

        $this->event = Event::create([
            'community_id' => $this->community->id,
            'organizer_id' => $this->user->id,
            'title' => 'Test Event',
            'slug' => Str::slug('Test Event'),
            'description' => 'Registration test event',
            'type' => EventType::IN_PERSON,
            'visibility' => EventVisibility::PUBLIC,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
            'location' => 'Test Location',
            'capacity' => 1,
        ]);
    }

    public function test_user_can_register_for_event(): void
    {
        $publisher = $this->mock(EventPublisherInterface::class);
        $publisher->shouldReceive('publish')->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $this->assertSame(
            RegistrationStatus::CONFIRMED,
            $registration->status
        );

        $this->assertNotNull($registration->check_in_code);
    }

    public function test_full_event_places_user_on_waitlist(): void
    {
        $firstUser = $this->user;

        $secondUser = User::factory()->create();

        $publisher = $this->mock(EventPublisherInterface::class);
        $publisher->shouldReceive('publish')->once();

        $service = app(RegistrationService::class);

        $first = $service->register($this->event->id, $firstUser->id);
        $second = $service->register($this->event->id, $secondUser->id);

        $this->assertSame(
            RegistrationStatus::CONFIRMED,
            $first->status
        );

        $this->assertSame(
            RegistrationStatus::WAITLISTED,
            $second->status
        );
    }

    public function test_cancelling_confirmed_registration_promotes_waitlisted_user(): void
    {
        $secondUser = User::factory()->create();

        $publisher = $this->mock(EventPublisherInterface::class);
        $publisher->shouldReceive('publish')->twice();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);
        $waitlisted = $service->register($this->event->id, $secondUser->id);

        $service->cancel($this->event->id, $this->user->id);

        $this->assertDatabaseHas('registrations', [
            'id' => $waitlisted->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);
    }

    public function test_check_in_marks_registration_as_attended(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $attended = app(RegistrationService::class)
            ->checkIn($registration->check_in_code);

        $this->assertSame(
            RegistrationStatus::ATTENDED,
            $attended->status
        );

        $this->assertNotNull($attended->checked_in_at);
        $this->assertNull($attended->check_in_code);
    }

    public function test_confirmed_registration_can_be_marked_absent(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);

        $registration = $service->markAbsent(
            $this->event->id,
            $this->user->id
        );

        $this->assertSame(
            RegistrationStatus::ABSENT,
            $registration->status
        );

        $this->assertNull($registration->check_in_code);
    }


    public function test_user_cannot_create_duplicate_registration(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $first = $service->register($this->event->id, $this->user->id);
        $second = $service->register($this->event->id, $this->user->id);

        $this->assertSame($first->id, $second->id);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_attended_registration_cannot_be_cancelled(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $registration = $service->register(
            $this->event->id,
            $this->user->id
        );

        $service->checkIn($registration->check_in_code);

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        $service->cancel(
            $this->event->id,
            $this->user->id
        );
    }

    public function test_event_capacity_is_never_exceeded(): void
    {
        $secondUser = User::factory()->create();
        $thirdUser = User::factory()->create();

        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);
        $second = $service->register($this->event->id, $secondUser->id);
        $third = $service->register($this->event->id, $thirdUser->id);

        $confirmedCount = \Modules\Registrations\Models\Registration::query()
            ->where('event_id', $this->event->id)
            ->whereIn('status', [
                RegistrationStatus::CONFIRMED->value,
                RegistrationStatus::ATTENDED->value,
            ])
            ->count();

        $this->assertSame(1, $confirmedCount);
        $this->assertSame(RegistrationStatus::WAITLISTED, $second->status);
        $this->assertSame(RegistrationStatus::WAITLISTED, $third->status);
    }

    public function test_cancelled_user_can_register_again(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->twice();

        $service = app(RegistrationService::class);

        $first = $service->register($this->event->id, $this->user->id);

        $service->cancel($this->event->id, $this->user->id);

        $second = $service->register($this->event->id, $this->user->id);

        $this->assertSame($first->id, $second->id);

        $this->assertSame(
            RegistrationStatus::CONFIRMED,
            $second->status
        );

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_check_in_code_cannot_be_reused(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $registration = $service->register(
            $this->event->id,
            $this->user->id
        );

        $service->checkIn($registration->check_in_code);

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        $service->checkIn($registration->check_in_code);
    }

    public function test_authenticated_user_can_register_through_api(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/events/{$this->event->id}/registrations");

        $response->assertCreated()
            ->assertJsonPath('message', 'Registration processed successfully.')
            ->assertJsonPath('data.status', RegistrationStatus::CONFIRMED->value);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);
    }

    public function test_guest_cannot_register_through_api(): void
    {
        $response = $this->postJson(
            "/api/v1/events/{$this->event->id}/registrations"
        );

        $response->assertUnauthorized();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_authenticated_user_can_cancel_registration_through_api(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        app(RegistrationService::class)->register(
            $this->event->id,
            $this->user->id
        );

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/v1/events/{$this->event->id}/registrations");

        $response->assertOk()
            ->assertJsonPath('message', 'Registration cancelled successfully.')
            ->assertJsonPath('data.status', RegistrationStatus::CANCELLED->value);

        $this->assertDatabaseHas('registrations', [
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);
    }

    public function test_guest_cannot_cancel_registration_through_api(): void
    {
        $response = $this->deleteJson(
            "/api/v1/events/{$this->event->id}/registrations"
        );

        $response->assertUnauthorized();

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_user_cannot_register_for_unpublished_event(): void
    {
        $this->event->update([
            'status' => EventStatus::DRAFT,
        ]);

        $this->mock(EventPublisherInterface::class)
            ->shouldNotReceive('publish');

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(RegistrationService::class)->register(
            $this->event->id,
            $this->user->id
        );
    }

    public function test_user_cannot_register_for_started_event(): void
    {
        $this->event->update([
            'starts_at' => now()->subHour(),
        ]);

        $this->mock(EventPublisherInterface::class)
            ->shouldNotReceive('publish');

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        app(RegistrationService::class)->register(
            $this->event->id,
            $this->user->id
        );
    }


    public function test_absent_registration_cannot_be_cancelled(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);

        $service->markAbsent($this->event->id, $this->user->id);

        $this->expectException(
            \Illuminate\Validation\ValidationException::class
        );

        $service->cancel($this->event->id, $this->user->id);
    }

    public function test_cancelling_waitlisted_registration_does_not_promote_another_user(): void
    {
        $secondUser = User::factory()->create();
        $thirdUser = User::factory()->create();

        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);
        $second = $service->register($this->event->id, $secondUser->id);
        $third = $service->register($this->event->id, $thirdUser->id);

        $service->cancel($this->event->id, $secondUser->id);

        $this->assertDatabaseHas('registrations', [
            'id' => $second->id,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $third->id,
            'status' => RegistrationStatus::WAITLISTED->value,
        ]);
    }

    public function test_oldest_waitlisted_user_is_promoted_first(): void
    {
        $secondUser = User::factory()->create();
        $thirdUser = User::factory()->create();

        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->times(2);

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);

        $second = $service->register($this->event->id, $secondUser->id);
        $third = $service->register($this->event->id, $thirdUser->id);

        $service->cancel($this->event->id, $this->user->id);

        $this->assertDatabaseHas('registrations', [
            'id' => $second->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $third->id,
            'status' => RegistrationStatus::WAITLISTED->value,
        ]);
    }


    public function test_cancelled_user_rejoining_waitlist_goes_to_the_end(): void
    {
        $secondUser = User::factory()->create();
        $thirdUser = User::factory()->create();

        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->twice();

        $service = app(RegistrationService::class);

        $service->register($this->event->id, $this->user->id);
        $second = $service->register($this->event->id, $secondUser->id);

        $service->cancel($this->event->id, $secondUser->id);

        $third = $service->register($this->event->id, $thirdUser->id);
        $secondAgain = $service->register($this->event->id, $secondUser->id);

        $service->cancel($this->event->id, $this->user->id);

        $this->assertDatabaseHas('registrations', [
            'id' => $third->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $secondAgain->id,
            'status' => RegistrationStatus::WAITLISTED->value,
        ]);
    }


    public function test_event_organizer_can_check_in_registered_user_through_api(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $response = $this->actingAs($this->user)
            ->postJson(route('registrations.check-in', $this->event->id), [
                'check_in_code' => $registration->check_in_code,
            ]);

        $response->assertOk();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::ATTENDED->value,
            'check_in_code' => null,
        ]);
    }

    public function test_non_organizer_cannot_check_in_registered_user(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->postJson(route('registrations.check-in', $this->event->id), [
                'check_in_code' => $registration->check_in_code,
            ]);

        $response->assertForbidden();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);
    }

    public function test_event_organizer_can_mark_registration_as_absent_through_api(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $response = $this->actingAs($this->user)
            ->patchJson(route('registrations.absent', [
                'eventId' => $this->event->id,
                'userId' => $this->user->id,
            ]));

        $response->assertOk();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::ABSENT->value,
        ]);
    }

    public function test_non_organizer_cannot_mark_registration_as_absent(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $registration = app(RegistrationService::class)
            ->register($this->event->id, $this->user->id);

        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->patchJson(route('registrations.absent', [
                'eventId' => $this->event->id,
                'userId' => $this->user->id,
            ]));

        $response->assertForbidden();

        $this->assertDatabaseHas('registrations', [
            'id' => $registration->id,
            'status' => RegistrationStatus::CONFIRMED->value,
        ]);
    }

    public function test_check_in_rejects_invalid_code(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson(route('registrations.check-in', $this->event->id), [
                'check_in_code' => 'invalid-code',
            ]);

        $response->assertNotFound();
    }


    public function test_registration_api_does_not_expose_check_in_code(): void
    {
        $this->mock(EventPublisherInterface::class)
            ->shouldReceive('publish')
            ->once();

        $response = $this->actingAs($this->user)
            ->postJson("/api/v1/events/{$this->event->id}/registrations");

        $response->assertCreated()
            ->assertJsonPath('data.status', RegistrationStatus::CONFIRMED->value)
            ->assertJsonMissingPath('data.check_in_code');

        $this->assertDatabaseHas('registrations', [
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
        ]);
    }


    public function test_unauthenticated_api_requests_return_json_errors(): void
    {
        $response = $this->postJson('/api/v1/events/1/registrations');

        $response->assertUnauthorized()
            ->assertJsonStructure([
                'message',
            ]);
    }
}
