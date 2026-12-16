<?php

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Audit\Models\AuditLog;
use Modules\Audit\Services\AuditService;
use Modules\Communities\Models\Community;
use Tests\TestCase;

class AuditServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_service_creates_log_with_user_and_auditable_model(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $user->id,
            'name' => 'Audit Test Community',
            'slug' => 'audit-test-community',
            'description' => 'Community for audit testing',
            'city' => 'Damascus',
        ]);

        $auditLog = app(AuditService::class)->log(
            user: $user,
            auditable: $community,
            action: 'community.created',
            oldValues: null,
            newValues: [
                'name' => $community->name,
                'slug' => $community->slug,
            ],
        );

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'user_id' => $user->id,
            'auditable_id' => $community->id,
            'auditable_type' => Community::class,
            'action' => 'community.created',
        ]);

        $this->assertSame($community->id, $auditLog->auditable->id);
        $this->assertSame($user->id, $auditLog->user->id);
        $this->assertSame(
            'Audit Test Community',
            $auditLog->new_values['name']
        );
    }

    public function test_community_can_retrieve_its_audit_logs(): void
    {
        $user = User::factory()->create();

        $community = Community::create([
            'owner_id' => $user->id,
            'name' => 'Audit Test Community',
            'slug' => 'audit-test-community',
            'description' => 'Testing audit relationship.',
            'city' => 'Damascus',
        ]);

        $auditLog = app(AuditService::class)->log(
            $user,
            $community,
            'community.created',
            null,
            ['name' => $community->name],
        );

        $this->assertTrue(
            $community->auditLogs()->whereKey($auditLog->id)->exists()
        );

        $this->assertTrue(
            $auditLog->auditable->is($community)
        );
    }
}
