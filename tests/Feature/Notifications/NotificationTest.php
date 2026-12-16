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

    

    
}
