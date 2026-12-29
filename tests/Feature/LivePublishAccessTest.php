<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access\RoleNames;
use App\Support\Live\LivePublishToken;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LivePublishAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_active_teacher_with_live_permission_can_issue_and_validate_a_publish_token(): void
    {
        $teacher = $this->activeUserWithRole(RoleNames::TEACHER);

        $response = $this->actingAs($teacher)->postJson('/live/publish-token');

        $response->assertOk()
            ->assertJsonStructure(['token', 'expires_in', 'whip_path']);

        $token = $response->json('token');

        $this->getJson('/live/authorize-publish', [
            'Authorization' => 'Bearer '.$token,
        ])->assertNoContent();
    }

    public function test_student_cannot_issue_a_publish_token(): void
    {
        $student = $this->activeUserWithRole(RoleNames::STUDENT);

        $this->actingAs($student)
            ->postJson('/live/publish-token')
            ->assertForbidden();
    }

    public function test_guest_cannot_issue_a_publish_token(): void
    {
        $this->postJson('/live/publish-token')->assertUnauthorized();
    }

    public function test_invalid_or_missing_bearer_token_is_rejected_by_publish_authorizer(): void
    {
        $this->getJson('/live/authorize-publish')->assertUnauthorized();

        $this->getJson('/live/authorize-publish', [
            'Authorization' => 'Bearer not-a-valid-token',
        ])->assertUnauthorized();
    }

    public function test_expired_publish_token_is_rejected(): void
    {
        $teacher = $this->activeUserWithRole(RoleNames::TEACHER);
        $tokens = app(LivePublishToken::class);
        $token = $tokens->issue($teacher);

        $this->travel(3)->minutes();

        $this->getJson('/live/authorize-publish', [
            'Authorization' => 'Bearer '.$token,
        ])->assertUnauthorized();
    }

    private function activeUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['account_status' => 'active'])->save();
        $user->assignRole($role);

        return $user;
    }
}
