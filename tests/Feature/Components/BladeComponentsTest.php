<?php

namespace Tests\Feature\Components;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Modules\Communities\Models\Community;
use Tests\TestCase;

class BladeComponentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_alert_component_renders_correctly(): void
    {
        $html = Blade::render(
            '<x-alert type="success" id="test-alert">Event created</x-alert>'
        );

        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringContainsString('id="test-alert"', $html);
        $this->assertStringContainsString('Event created', $html);
    }

    public function test_class_based_badge_component_renders_correctly(): void
    {
        $html = Blade::render(
            '<x-badge type="success">Published</x-badge>'
        );

        $this->assertStringContainsString('badge-success', $html);
        $this->assertStringContainsString('Published', $html);
    }

    public function test_main_layout_renders_named_header_slot(): void
    {
        $html = Blade::render('
            <x-layouts.app>
                <x-slot:header>
                    <h1>Test Header</h1>
                </x-slot:header>

                Main Content
            </x-layouts.app>
        ');

        $this->assertStringContainsString('Test Header', $html);
        $this->assertStringContainsString('Main Content', $html);
    }

    public function test_organizer_layout_renders_content(): void
    {
        $html = Blade::render(
            '<x-layouts.organizer>Organizer Content</x-layouts.organizer>'
        );

        $this->assertStringContainsString('Organizer Dashboard', $html);
        $this->assertStringContainsString('Organizer Panel', $html);
        $this->assertStringContainsString('Organizer Content', $html);
    }

    public function test_datetime_directive_formats_date(): void
    {
        $html = Blade::render(
            "@datetime('2026-12-16 14:30:00')"
        );

        $this->assertStringContainsString('2026-12-16 14:30', $html);
    }

    public function test_datetime_directive_handles_null_value(): void
    {
        $html = Blade::render('@datetime(null)');

        $this->assertSame('', trim($html));
    }

    public function test_organizer_directive_allows_community_owner(): void
    {
        $user = User::factory()->create();

        Community::create([
            'owner_id' => $user->id,
            'name' => 'Test Community',
            'slug' => 'test-community',
        ]);

        $this->actingAs($user);

        $html = Blade::render(
            '@organizer Organizer Access @else No Access @endorganizer'
        );

        $this->assertStringContainsString('Organizer Access', $html);
        $this->assertStringNotContainsString('No Access', $html);
    }

    public function test_organizer_directive_denies_user_without_community(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $html = Blade::render(
            '@organizer Organizer Access @else No Access @endorganizer'
        );

        $this->assertStringContainsString('No Access', $html);
        $this->assertStringNotContainsString('Organizer Access', $html);
    }

    public function test_organizer_directive_denies_guest(): void
    {
        $html = Blade::render(
            '@organizer Organizer Access @else No Access @endorganizer'
        );

        $this->assertStringContainsString('No Access', $html);
    }
}
