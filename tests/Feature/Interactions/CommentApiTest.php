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
use Modules\Interactions\Models\Comment;
use Tests\TestCase;
use Modules\Interactions\Models\Attachment;

class CommentApiTest extends TestCase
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

    public function test_guest_can_view_event_comments(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $event->comments()->create([
            'user_id' => $user->id,
            'body' => 'Test comment',
        ]);

        $this->getJson(route('api.v1.events.comments.index', $event))
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Test comment');
    }

    public function test_authenticated_user_can_create_event_comment(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.comments.store', $event), [
                'body' => 'A useful comment',
            ])
            ->assertCreated()
            ->assertJsonPath('data.body', 'A useful comment');

        $this->assertDatabaseHas('comments', [
            'user_id' => $user->id,
            'commentable_type' => Event::class,
            'commentable_id' => $event->id,
            'body' => 'A useful comment',
        ]);
    }

    public function test_guest_cannot_create_event_comment(): void
    {
        $event = $this->createPublishedEvent();

        $this->postJson(route('api.v1.events.comments.store', $event), [
            'body' => 'Guest comment',
        ])->assertUnauthorized();
    }

    public function test_user_cannot_delete_another_users_comment(): void
    {
        $event = $this->createPublishedEvent();
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $comment = $event->comments()->create([
            'user_id' => $owner->id,
            'body' => 'Owner comment',
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->deleteJson(route(
                'api.v1.events.comments.destroy',
                [$event, $comment->id]
            ))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_comment_owner_can_delete_own_comment(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $comment = $event->comments()->create([
            'user_id' => $user->id,
            'body' => 'My comment',
        ]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson(route(
                'api.v1.events.comments.destroy',
                [$event, $comment->id]
            ))
            ->assertOk();

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_comment_body_is_required(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson(route('api.v1.events.comments.store', $event), [
                'body' => '',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_event_organizer_can_delete_another_users_comment(): void
    {
        $event = $this->createPublishedEvent();
        $commenter = User::factory()->create();

        $comment = $event->comments()->create([
            'user_id' => $commenter->id,
            'body' => 'A comment that needs moderation.',
        ]);

        $organizer = User::findOrFail($event->organizer_id);

        $this->actingAs($organizer, 'sanctum')
            ->deleteJson(route('api.v1.events.comments.destroy', [
                'event' => $event->id,
                'commentId' => $comment->id,
            ]))
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_event_has_polymorphic_attachments_comments_and_reports(): void
    {
        $event = $this->createPublishedEvent();
        $user = User::factory()->create();

        $attachment = $event->attachments()->create([
            'uploaded_by' => $user->id,
            'collection' => 'default',
            'disk' => 'private',
            'path' => 'events/test-file.pdf',
            'original_name' => 'test-file.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);

        $comment = $event->comments()->create([
            'user_id' => $user->id,
            'body' => 'Polymorphic comment test.',
        ]);

        $report = $event->reports()->create([
            'reporter_id' => $user->id,
            'reason' => 'Polymorphic report test.',
            'status' => 'pending',
        ]);

        $this->assertInstanceOf(Event::class, $attachment->fresh()->attachable);
        $this->assertInstanceOf(Event::class, $comment->fresh()->commentable);
        $this->assertInstanceOf(Event::class, $report->fresh()->reportable);

        $this->assertTrue($event->attachments()->whereKey($attachment->id)->exists());
        $this->assertTrue($event->comments()->whereKey($comment->id)->exists());
        $this->assertTrue($event->reports()->whereKey($report->id)->exists());

        $this->assertInstanceOf(User::class, $attachment->fresh()->uploader);
    }
}
