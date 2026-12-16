<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Modules\Notifications\Notifications\EventCancelledNotification;
use Modules\Notifications\Notifications\RegistrationConfirmedNotification;
use Modules\Notifications\Notifications\WaitlistPromotedNotification;
use Modules\Registrations\Events\RegistrationConfirmed;
use Modules\Registrations\Events\WaitlistPromoted;
use Modules\Events\Events\EventCancelled;
use Tests\TestCase;
use Illuminate\Support\Str;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;
use Modules\Events\Models\Event;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_confirmation_sends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        event(new RegistrationConfirmed(
            registrationId: 1,
            eventId: 10,
            userId: $user->id,
        ));

        Notification::assertSentTo(
            $user,
            RegistrationConfirmedNotification::class
        );
    }

    public function test_waitlist_promotion_sends_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        event(new WaitlistPromoted(
            registrationId: 1,
            eventId: 10,
            userId: $user->id,
        ));

        Notification::assertSentTo(
            $user,
            WaitlistPromotedNotification::class
        );
    }

    public function test_event_cancellation_notifies_confirmed_and_waitlisted_users(): void
    {
        Notification::fake();

        $confirmedUser = User::factory()->create();
        $waitlistedUser = User::factory()->create();
        $cancelledUser = User::factory()->create();

        $event = $this->createTestEvent($confirmedUser);

        DB::table('registrations')->insert([
            [
                'event_id' => $event->id,
                'user_id' => $confirmedUser->id,
                'status' => 'confirmed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_id' => $event->id,
                'user_id' => $waitlistedUser->id,
                'status' => 'waitlisted',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'event_id' => $event->id,
                'user_id' => $cancelledUser->id,
                'status' => 'cancelled',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        event(new EventCancelled(
            eventId: $event->id,
            communityId: $event->community_id,
        ));

        Notification::assertSentTo(
            $confirmedUser,
            EventCancelledNotification::class
        );

        Notification::assertSentTo(
            $waitlistedUser,
            EventCancelledNotification::class
        );

        Notification::assertNotSentTo(
            $cancelledUser,
            EventCancelledNotification::class
        );
    }

    private function createDatabaseNotification(User $user): string
    {
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'test_notification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'type' => 'test_notification',
                'message' => 'Test notification',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    private function createTestEvent(User $user): Event
    {
        $community = Community::create([
            'owner_id' => $user->id,
            'name' => 'Test Community',
            'slug' => 'test-community',
            'description' => 'Notification test community',
            'city' => 'Damascus',
        ]);

        return Event::create([
            'community_id' => $community->id,
            'organizer_id' => $user->id,
            'title' => 'Test Event',
            'slug' => Str::slug('Test Event'),
            'description' => 'Notification test event',
            'type' => EventType::IN_PERSON,
            'visibility' => EventVisibility::PUBLIC,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
            'location' => 'Test Location',
            'capacity' => 10,
        ]);
    }

    public function test_authenticated_user_can_view_own_notifications_api(): void
    {
        $user = User::factory()->create();

        $notificationId = $this->createDatabaseNotification($user);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/notifications');

        $response->assertOk()
            ->assertJsonPath('data.0.id', $notificationId)
            ->assertJsonPath('meta.unread_count', 1);
    }

    public function test_user_cannot_view_other_users_notifications(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $this->createDatabaseNotification($anotherUser);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/notifications');

        $response->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.unread_count', 0);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();

        $notificationId = $this->createDatabaseNotification($user);

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/notifications/{$notificationId}/read");

        $response->assertOk()
            ->assertJsonPath('data.id', $notificationId)
            ->assertJsonPath('data.read_at', fn($value) => $value !== null);

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'notifiable_id' => $user->id,
        ]);

        $this->assertNotNull(
            DB::table('notifications')
                ->where('id', $notificationId)
                ->value('read_at')
        );
    }

    public function test_user_cannot_mark_other_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        $notificationId = $this->createDatabaseNotification($anotherUser);

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/notifications/{$notificationId}/read");

        $response->assertNotFound();

        $this->assertNull(
            DB::table('notifications')
                ->where('id', $notificationId)
                ->value('read_at')
        );
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $user = User::factory()->create();

        $firstId = $this->createDatabaseNotification($user);
        $secondId = $this->createDatabaseNotification($user);

        $response = $this->actingAs($user)
            ->patchJson('/api/v1/notifications/read-all');

        $response->assertOk()
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('notifications', [
            'notifiable_id' => $user->id,
            'read_at' => null,
        ]);
    }

    public function test_guest_cannot_access_notifications_api(): void
    {
        $this->getJson('/api/v1/notifications')
            ->assertUnauthorized();

        $this->patchJson('/api/v1/notifications/read-all')
            ->assertUnauthorized();
    }
}
