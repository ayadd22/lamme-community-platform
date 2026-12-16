<?php

namespace Tests\Feature\Events;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Communities\Enums\MembershipRole;
use Modules\Communities\Models\Community;
use Modules\Communities\Models\CommunityMembership;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Models\Event;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function createCommunityWithOrganizer(): array
    {
        $owner = User::factory()->create();

        $community = Community::create([
            'owner_id' => $owner->id,
            'name' => 'Developers Community',
            'slug' => 'developers-community',
        ]);

        CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $owner->id,
            'role' => MembershipRole::ORGANIZER,
        ]);

        return [$owner, $community];
    }

    private function createEvent(User $organizer, Community $community): Event
    {
        return Event::create([
            'community_id' => $community->id,
            'organizer_id' => $organizer->id,
            'title' => 'Laravel Meetup',
            'slug' => 'laravel-meetup',
            'description' => 'A Laravel community event.',
            'type' => 'in_person',
            'visibility' => 'public',
            'status' => EventStatus::DRAFT,
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(2),
            'location' => 'Damascus',
            'capacity' => 50,
        ]);
    }

    public function test_organizer_can_create_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $response = $this->actingAs($organizer)->post(
            route('events.store'),
            [
                'community_id' => $community->id,
                'title' => 'Laravel Meetup',
                'description' => 'A Laravel community event.',
                'type' => 'in_person',
                'visibility' => 'public',
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(2)->format('Y-m-d H:i:s'),
                'location' => 'Damascus',
                'capacity' => 50,
            ]
        );

        $event = Event::where('title', 'Laravel Meetup')->first();

        $response->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'community_id' => $community->id,
            'organizer_id' => $organizer->id,
            'title' => 'Laravel Meetup',
            'status' => EventStatus::DRAFT->value,
        ]);
    }

    public function test_organizer_can_publish_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $response = $this->actingAs($organizer)->patch(
            route('events.publish', $event)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::PUBLISHED->value,
        ]);
    }

    public function test_organizer_can_cancel_published_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->actingAs($organizer)->patch(
            route('events.cancel', $event)
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::CANCELLED->value,
        ]);
    }



    public function test_non_organizer_cannot_publish_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->patch(
            route('events.publish', $event)
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'status' => EventStatus::DRAFT->value,
        ]);
    }
    public function test_guest_can_view_published_events(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->get(route('events.index'));

        $response->assertOk();
        $response->assertSee('Laravel Meetup');
    }

    public function test_guest_can_view_published_event_details(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->get(route('events.show', $event));

        $response->assertOk();
        $response->assertSee('Laravel Meetup');
        $response->assertSee('Developers Community');
    }
    public function test_guest_cannot_view_cancelled_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::CANCELLED,
        ]);

        $response = $this->get(route('events.show', $event));

        $response->assertNotFound();
    }

    public function test_organizer_can_upload_event_cover_image(): void
    {
        Storage::fake('private');

        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $response = $this->actingAs($organizer)->post(
            route('events.store'),
            [
                'community_id' => $community->id,
                'title' => 'Event With Cover',
                'description' => 'An event with a cover image.',
                'type' => 'in_person',
                'visibility' => 'public',
                'starts_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(3)->addHours(2)->format('Y-m-d H:i:s'),
                'location' => 'Damascus',
                'capacity' => 50,
                'cover_image' => UploadedFile::fake()->image('cover.jpg'),
            ]
        );

        $event = Event::where('title', 'Event With Cover')->firstOrFail();

        $response->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('attachments', [
            'attachable_id' => $event->id,
            'attachable_type' => Event::class,
            'collection' => 'cover',
            'disk' => 'private',
        ]);

        $this->assertTrue(
            Storage::disk('private')->exists($event->coverImage->path)
        );
    }

    public function test_organizer_can_update_event(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $response = $this->actingAs($organizer)->put(
            route('events.update', $event),
            [
                'title' => 'Updated Laravel Meetup',
                'description' => 'Updated event description.',
            ]
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Laravel Meetup',
            'description' => 'Updated event description.',
        ]);
    }

    public function test_event_observer_clears_cache_when_event_is_updated(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        Cache::put('events.index', 'cached events', 300);
        Cache::put('events.upcoming', 'cached upcoming', 300);
        Cache::put("events.show.{$event->id}", 'cached event', 300);

        $event->update([
            'title' => 'Updated Event Title',
        ]);

        $this->assertNull(Cache::get('events.index'));
        $this->assertNull(Cache::get('events.upcoming'));
        $this->assertNull(Cache::get("events.show.{$event->id}"));
    }
}
