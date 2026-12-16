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
use Modules\Events\Models\Category;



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


    private function createEvent(
        User $organizer,
        Community $community,
        string $title = 'Laravel Meetup',
        string $slug = 'laravel-meetup'
    ): Event {
        return Event::create([
            'community_id' => $community->id,
            'organizer_id' => $organizer->id,
            'title' => $title,
            'slug' => $slug,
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


    public function test_guest_can_view_published_events_through_api(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonPath('message', 'Events retrieved successfully.')
            ->assertJsonPath('data.0.id', $event->id)
            ->assertJsonPath('data.0.title', 'Laravel Meetup');
    }

    public function test_guest_can_view_published_event_details_through_api(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->getJson("/api/v1/events/{$event->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Event retrieved successfully.')
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.title', 'Laravel Meetup')
            ->assertJsonPath('data.community.name', 'Developers Community');
    }

    public function test_api_events_can_be_filtered_by_type(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
        ]);

        $response = $this->getJson('/api/v1/events?type=in_person');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $event->id);

        $response = $this->getJson('/api/v1/events?type=online');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_community_only_events_are_visible_only_to_community_members(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        $event->update([
            'status' => EventStatus::PUBLISHED,
            'visibility' => 'community_only',
        ]);

        $guestResponse = $this->getJson('/api/v1/events');

        $guestResponse->assertOk()
            ->assertJsonCount(0, 'data');

        $guestDetailsResponse = $this->getJson(
            "/api/v1/events/{$event->id}"
        );

        $guestDetailsResponse->assertForbidden();

        $member = User::factory()->create();

        CommunityMembership::create([
            'community_id' => $community->id,
            'user_id' => $member->id,
            'role' => MembershipRole::MEMBER,
        ]);

        $memberResponse = $this->actingAs($member)
            ->getJson('/api/v1/events');

        $memberResponse->assertOk()
            ->assertJsonPath('data.0.id', $event->id);

        $memberDetailsResponse = $this->actingAs($member)
            ->getJson("/api/v1/events/{$event->id}");

        $memberDetailsResponse->assertOk()
            ->assertJsonPath('data.id', $event->id);
    }

    public function test_api_events_are_paginated(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        for ($i = 1; $i <= 13; $i++) {
            $event = $this->createEvent($organizer, $community);

            $event->update([
                'title' => "Laravel Meetup {$i}",
                'slug' => "laravel-meetup-{$i}",
                'status' => EventStatus::PUBLISHED,
                'starts_at' => now()->addDays($i),
            ]);
        }

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 13)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.current_page', 1);

        $secondPage = $this->getJson('/api/v1/events?page=2');

        $secondPage->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }




    public function test_api_events_can_be_filtered_by_community(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);
        $event->update(['status' => EventStatus::PUBLISHED]);

        $otherCommunity = Community::create([
            'owner_id' => $organizer->id,
            'name' => 'Other Community',
            'slug' => 'other-community',
        ]);

        $otherEvent = $this->createEvent(
            $organizer,
            $otherCommunity,
            'Other Community Event',
            'other-community-event'
        );

        $otherEvent->update(['status' => EventStatus::PUBLISHED]);

        $response = $this->getJson(
            "/api/v1/events?community_id={$community->id}"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $event->id);
    }





    public function test_api_events_can_be_filtered_by_category(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $category = Category::create([
            'name' => 'Technology',
            'slug' => 'technology',
            'description' => 'Technology events',
        ]);

        $otherCategory = Category::create([
            'name' => 'Business',
            'slug' => 'business',
            'description' => 'Business events',
        ]);

        $event = $this->createEvent($organizer, $community);
        $event->update([
            'status' => EventStatus::PUBLISHED,
            'category_id' => $category->id,
        ]);

        $otherEvent = $this->createEvent(
            $organizer,
            $community,
            'Business Meetup',
            'business-meetup'
        );

        $otherEvent->update([
            'status' => EventStatus::PUBLISHED,
            'category_id' => $otherCategory->id,
        ]);

        $response = $this->getJson(
            "/api/v1/events?category_id={$category->id}"
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $event->id);
    }


    public function test_api_events_can_be_filtered_by_date_from(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        foreach ([1, 5, 10] as $days) {
            $event = $this->createEvent($organizer, $community);

            $event->update([
                'title' => "Event {$days}",
                'slug' => "event-{$days}",
                'status' => EventStatus::PUBLISHED,
                'starts_at' => now()->addDays($days),
            ]);
        }

        $response = $this->getJson(
            '/api/v1/events?date_from=' . now()->addDays(5)->toDateString()
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_api_events_can_be_filtered_by_date_to(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        foreach ([1, 5, 10] as $days) {
            $event = $this->createEvent($organizer, $community);

            $event->update([
                'title' => "Event {$days}",
                'slug' => "event-{$days}",
                'status' => EventStatus::PUBLISHED,
                'starts_at' => now()->addDays($days),
            ]);
        }

        $response = $this->getJson(
            '/api/v1/events?date_to=' . now()->addDays(5)->toDateString()
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_api_events_reject_invalid_filters(): void
    {
        $response = $this->getJson(
            '/api/v1/events?type=invalid'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);

        $response = $this->getJson(
            '/api/v1/events?date_from=invalid-date'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['date_from']);

        $response = $this->getJson(
            '/api/v1/events?date_from=2026-12-20&date_to=2026-12-19'
        );

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_event_observer_clears_cache_when_event_is_created(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        Cache::put('events.index', 'cached events', 300);
        Cache::put('events.upcoming', 'cached upcoming', 300);
        Cache::put('events.show.999', 'cached event', 300);

        $event = $this->createEvent($organizer, $community);

        $this->assertNull(Cache::get('events.index'));
        $this->assertNull(Cache::get('events.upcoming'));
        $this->assertNull(Cache::get("events.show.{$event->id}"));
    }

    public function test_event_observer_clears_cache_when_event_is_deleted(): void
    {
        [$organizer, $community] = $this->createCommunityWithOrganizer();

        $event = $this->createEvent($organizer, $community);

        Cache::put('events.index', 'cached events', 300);
        Cache::put('events.upcoming', 'cached upcoming', 300);
        Cache::put("events.show.{$event->id}", 'cached event', 300);

        $event->delete();

        $this->assertNull(Cache::get('events.index'));
        $this->assertNull(Cache::get('events.upcoming'));
        $this->assertNull(Cache::get("events.show.{$event->id}"));
    }
}
