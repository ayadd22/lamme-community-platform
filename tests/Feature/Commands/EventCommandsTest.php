<?php

namespace Tests\Feature\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class EventCommandsTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;
    private Community $community;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = User::factory()->create();

        $this->community = Community::create([
            'owner_id' => $this->organizer->id,
            'name' => 'Commands Test Community',
            'slug' => 'commands-test-community',
            'description' => 'Community for command tests',
            'city' => 'Damascus',
        ]);
    }

    private function createEvent(
        string $title,
        $startsAt,
        $endsAt,
        EventStatus $status = EventStatus::PUBLISHED
    ): Event {
        return Event::create([
            'community_id' => $this->community->id,
            'organizer_id' => $this->organizer->id,
            'title' => $title,
            'slug' => str()->slug($title),
            'description' => 'Event command test.',
            'type' => 'in_person',
            'visibility' => 'public',
            'status' => $status,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => 'Damascus',
            'capacity' => 50,
        ]);
    }

    private function createRegistration(
        Event $event,
        User $user,
        RegistrationStatus $status
    ): Registration {
        return Registration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => $status,
        ]);
    }

    public function test_reminder_command_notifies_only_confirmed_users_for_upcoming_events(): void
    {
        $event = $this->createEvent(
            'Upcoming Reminder Event',
            now()->addHours(12),
            now()->addHours(14)
        );

        $confirmedUser = User::factory()->create();
        $waitlistedUser = User::factory()->create();
        $cancelledUser = User::factory()->create();

        $this->createRegistration($event, $confirmedUser, RegistrationStatus::CONFIRMED);
        $this->createRegistration($event, $waitlistedUser, RegistrationStatus::WAITLISTED);
        $this->createRegistration($event, $cancelledUser, RegistrationStatus::CANCELLED);

        $outsideWindowEvent = $this->createEvent(
            'Outside Reminder Window',
            now()->addHours(30),
            now()->addHours(32)
        );

        $outsideWindowUser = User::factory()->create();
        $this->createRegistration($outsideWindowEvent, $outsideWindowUser, RegistrationStatus::CONFIRMED);

        $draftEvent = $this->createEvent(
            'Draft Reminder Event',
            now()->addHours(12),
            now()->addHours(14),
            EventStatus::DRAFT
        );

        $draftUser = User::factory()->create();
        $this->createRegistration($draftEvent, $draftUser, RegistrationStatus::CONFIRMED);

        $this->artisan('events:send-reminders')->assertExitCode(0);

        $this->assertDatabaseCount('notifications', 1);

        $notification = DB::table('notifications')
            ->where('notifiable_id', $confirmedUser->id)
            ->first();

        $this->assertNotNull($notification);
        $this->assertSame(
            'event_reminder',
            json_decode($notification->data, true)['type']
        );
    }

    public function test_reminder_command_does_not_send_duplicate_notifications(): void
    {
        $event = $this->createEvent(
            'Reminder Duplicate Test',
            now()->addHours(5),
            now()->addHours(7)
        );

        $user = User::factory()->create();

        $this->createRegistration($event, $user, RegistrationStatus::CONFIRMED);

        $this->artisan('events:send-reminders')->assertExitCode(0);
        $this->artisan('events:send-reminders')->assertExitCode(0);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_expired_events_command_completes_events_and_marks_confirmed_registrations_absent(): void
    {
        $event = $this->createEvent(
            'Expired Event',
            now()->subHours(4),
            now()->subHours(2)
        );

        $confirmedUser = User::factory()->create();
        $attendedUser = User::factory()->create();
        $cancelledUser = User::factory()->create();

        $confirmed = $this->createRegistration($event, $confirmedUser, RegistrationStatus::CONFIRMED);
        $attended = $this->createRegistration($event, $attendedUser, RegistrationStatus::ATTENDED);
        $cancelled = $this->createRegistration($event, $cancelledUser, RegistrationStatus::CANCELLED);

        $this->artisan('events:complete-expired')->assertExitCode(0);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::COMPLETED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $confirmed->id,
            'status' => RegistrationStatus::ABSENT->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $attended->id,
            'status' => RegistrationStatus::ATTENDED->value,
        ]);

        $this->assertDatabaseHas('registrations', [
            'id' => $cancelled->id,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);
    }

    public function test_expired_events_command_does_not_complete_future_events(): void
    {
        $futureEvent = $this->createEvent(
            'Future Event',
            now()->addHours(5),
            now()->addHours(7)
        );

        $this->artisan('events:complete-expired')->assertExitCode(0);

        $this->assertDatabaseHas('events', [
            'id' => $futureEvent->id,
            'status' => EventStatus::PUBLISHED->value,
        ]);
    }


    public function test_reminder_command_does_not_send_notifications_when_notifications_are_disabled(): void
    {
        config(['notifications.enabled' => false]);

        $event = $this->createEvent(
            'Disabled Reminder Event',
            now()->addHours(5),
            now()->addHours(7)
        );

        $user = User::factory()->create();

        $this->createRegistration(
            $event,
            $user,
            RegistrationStatus::CONFIRMED
        );

        $this->artisan('events:send-reminders')
            ->expectsOutput('Notifications are disabled. No reminders sent.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('notifications', 0);
    }
}
