<?php

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Audit\Models\AuditLog;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventType;
use Modules\Events\Enums\EventVisibility;
use Modules\Events\Models\Event;
use Modules\Registrations\Enums\RegistrationStatus;
use Modules\Registrations\Models\Registration;
use Tests\TestCase;

class RegistrationObserverTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $this->user->id,
            'name' => 'Observer Test Community',
            'slug' => 'observer-test-community',
            'description' => 'Testing registration observer',
            'city' => 'Damascus',
        ]);

        $this->event = Event::create([
            'community_id' => $community->id,
            'organizer_id' => $this->user->id,
            'title' => 'Observer Test Event',
            'slug' => Str::slug('Observer Test Event'),
            'description' => 'Testing registration audit',
            'type' => EventType::IN_PERSON,
            'visibility' => EventVisibility::PUBLIC,
            'status' => EventStatus::PUBLISHED,
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
            'location' => 'Damascus',
            'capacity' => 10,
        ]);
    }

    public function test_registration_status_change_creates_audit_log(): void
    {
        $registration = Registration::create([
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $this->actingAs($this->user);

        $registration->update([
            'status' => RegistrationStatus::CANCELLED,
        ]);

        $auditLog = AuditLog::query()
            ->where('auditable_type', Registration::class)
            ->where('auditable_id', $registration->id)
            ->where('action', 'registration.status_changed')
            ->firstOrFail();

        $this->assertSame($this->user->id, $auditLog->user_id);

        $this->assertSame(
            RegistrationStatus::CONFIRMED->value,
            $auditLog->old_values['status']
        );

        $this->assertSame(
            RegistrationStatus::CANCELLED->value,
            $auditLog->new_values['status']
        );

        $this->assertTrue($auditLog->auditable->is($registration));
    }

    public function test_registration_non_status_update_does_not_create_audit_log(): void
    {
        $registration = Registration::create([
            'event_id' => $this->event->id,
            'user_id' => $this->user->id,
            'status' => RegistrationStatus::CONFIRMED,
        ]);

        $registration->update([
            'waitlist_position' => 2,
        ]);

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
