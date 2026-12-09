<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Services\EventMembershipService;
use App\Services\EventService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_create_event_with_an_active_teacher_manager(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);

        $response = $this->actingAs($admin)->post(route('events.store'), [
            'title' => 'Pentas Seni Sekolah',
            'description' => 'Dokumentasi kegiatan akhir semester.',
            'starts_at' => '2026-12-20 08:00:00',
            'ends_at' => '2026-12-20 16:00:00',
            'visibility' => 'internal',
            'manager_public_id' => $teacher->public_id,
        ]);

        $event = Event::query()->where('title', 'Pentas Seni Sekolah')->firstOrFail();

        $response->assertRedirect(route('events.show', $event));

        $this->assertMatchesRegularExpression(
            '/\A[0-9A-HJKMNP-TV-Z]{26}\z/',
            $event->public_id
        );

        $this->assertDatabaseHas('event_memberships', [
            'event_id' => $event->id,
            'user_id' => $teacher->id,
            'membership_role' => 'manager',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('event_membership_events', [
            'event_id' => $event->id,
            'user_id' => $teacher->id,
            'old_status' => null,
            'new_status' => 'active',
            'reason_code' => 'member_assigned',
            'actor_user_id' => $admin->id,
        ]);

        $this->assertStringEndsWith(
            '/events/'.$event->public_id,
            route('events.show', $event)
        );

        $this->get('/events/'.$event->getKey())->assertNotFound();
    }

    public function test_teacher_can_only_view_events_where_the_teacher_is_an_active_member(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $assignedTeacher = $this->accountWithRole(RoleNames::TEACHER);
        $otherTeacher = $this->accountWithRole(RoleNames::TEACHER);

        $event = $this->createEvent($admin, $assignedTeacher);

        $this->actingAs($assignedTeacher)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Kegiatan Uji');

        $this->actingAs($otherTeacher)
            ->get(route('events.index'))
            ->assertOk()
            ->assertDontSee('Kegiatan Uji');

        $this->get(route('events.show', $event))->assertNotFound();

        $this->post(route('events.store'), [
            'title' => 'Kegiatan Tidak Sah',
            'manager_public_id' => $assignedTeacher->public_id,
        ])->assertForbidden();
    }

    public function test_assigned_teacher_manager_can_assign_student_as_contributor(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $student = $this->accountWithRole(RoleNames::STUDENT);
        $event = $this->createEvent($admin, $teacher);

        $this->actingAs($teacher)
            ->post(route('events.members.assign', $event), [
                'user_public_id' => $student->public_id,
                'membership_role' => 'contributor',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('event_memberships', [
            'event_id' => $event->id,
            'user_id' => $student->id,
            'membership_role' => 'contributor',
            'status' => 'active',
        ]);
    }

    public function test_assigned_teacher_cannot_revoke_another_manager(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $firstManager = $this->accountWithRole(RoleNames::TEACHER);
        $secondManager = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $firstManager);

        app(EventMembershipService::class)->assign(
            $admin,
            $event,
            $secondManager,
            'manager'
        );

        $this->actingAs($firstManager)
            ->delete(route('events.members.revoke', [$event, $secondManager]))
            ->assertForbidden();

        $this->assertDatabaseHas('event_memberships', [
            'event_id' => $event->id,
            'user_id' => $secondManager->id,
            'membership_role' => 'manager',
            'status' => 'active',
        ]);
    }

    public function test_assigned_teacher_cannot_assign_another_manager(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $manager = $this->accountWithRole(RoleNames::TEACHER);
        $secondTeacher = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $manager);

        $this->actingAs($manager)
            ->post(route('events.members.assign', $event), [
                'user_public_id' => $secondTeacher->public_id,
                'membership_role' => 'manager',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('event_memberships', [
            'event_id' => $event->id,
            'user_id' => $secondTeacher->id,
        ]);
    }

    public function test_student_can_view_assigned_event_but_cannot_manage_members(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $student = $this->accountWithRole(RoleNames::STUDENT);
        $anotherStudent = $this->accountWithRole(RoleNames::STUDENT);
        $event = $this->createEvent($admin, $teacher);

        app(EventMembershipService::class)->assign(
            $admin,
            $event,
            $student,
            'contributor'
        );

        $this->actingAs($student)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Kegiatan Uji')
            ->assertDontSee($teacher->name);

        $this->post(route('events.members.assign', $event), [
            'user_public_id' => $anotherStudent->public_id,
            'membership_role' => 'contributor',
        ])->assertForbidden();
    }

    public function test_teacher_without_event_membership_is_denied_before_member_id_validation(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $manager = $this->accountWithRole(RoleNames::TEACHER);
        $unassignedTeacher = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $manager);

        $this->actingAs($unassignedTeacher)
            ->post(route('events.members.assign', $event), [
                'user_public_id' => '00000000000000000000000000',
                'membership_role' => 'contributor',
            ])
            ->assertForbidden();
    }

    public function test_assigned_teacher_can_update_event_but_cannot_publish_or_archive_it(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $teacher);

        $this->actingAs($teacher)
            ->patch(route('events.update', $event), [
                'title' => 'Kegiatan Uji Diperbarui',
                'description' => 'Deskripsi yang diperbarui.',
                'starts_at' => null,
                'ends_at' => null,
                'status' => 'open',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Kegiatan Uji Diperbarui',
            'status' => 'open',
            'visibility' => 'internal',
        ]);

        $this->patch(route('events.update', $event), [
            'title' => 'Tidak Boleh Dipublikasikan',
            'description' => null,
            'starts_at' => null,
            'ends_at' => null,
            'status' => 'archived',
            'visibility' => 'public',
        ])->assertSessionHasErrors('visibility');

        $this->patch(route('events.update', $event), [
            'title' => 'Tidak Boleh Diarsipkan',
            'description' => null,
            'starts_at' => null,
            'ends_at' => null,
            'status' => 'archived',
        ])->assertForbidden();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Kegiatan Uji Diperbarui',
            'status' => 'open',
            'visibility' => 'internal',
        ]);
    }

    public function test_membership_revocation_and_reactivation_preserve_append_only_history(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $student = $this->accountWithRole(RoleNames::STUDENT);
        $event = $this->createEvent($admin, $teacher);
        $service = app(EventMembershipService::class);

        $service->assign($admin, $event, $student, 'contributor');
        $service->revoke($admin, $event, $student);
        $service->assign($admin, $event, $student, 'contributor');

        $membership = EventMembership::query()
            ->where('event_id', $event->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertSame('active', $membership->status);
        $this->assertDatabaseCount('event_membership_events', 4);
        $this->assertDatabaseHas('event_membership_events', [
            'event_id' => $event->id,
            'user_id' => $student->id,
            'reason_code' => 'member_revoked',
            'new_status' => 'revoked',
        ]);
        $this->assertDatabaseHas('event_membership_events', [
            'event_id' => $event->id,
            'user_id' => $student->id,
            'reason_code' => 'member_reactivated',
            'new_status' => 'active',
        ]);
    }

    public function test_event_must_keep_at_least_one_active_manager(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $teacher);

        try {
            app(EventMembershipService::class)->revoke($admin, $event, $teacher);
            $this->fail('Penugasan pengelola terakhir seharusnya tidak dapat dicabut.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('membership', $exception->errors());
        }

        $this->assertDatabaseHas('event_memberships', [
            'event_id' => $event->id,
            'user_id' => $teacher->id,
            'membership_role' => 'manager',
            'status' => 'active',
        ]);
    }

    public function test_pending_or_unverified_accounts_cannot_be_assigned_to_events(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $pending = User::factory()->create([
            'account_status' => 'pending',
            'activated_at' => null,
        ]);
        $event = $this->createEvent($admin, $teacher);

        try {
            app(EventMembershipService::class)->assign(
                $admin,
                $event,
                $pending,
                'contributor'
            );
            $this->fail('Akun pending seharusnya tidak dapat ditugaskan.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user_public_id', $exception->errors());
        }
    }

    public function test_event_membership_history_rejects_update(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $event = $this->createEvent($admin, $teacher);

        $historyId = DB::table('event_membership_events')
            ->where('event_id', $event->id)
            ->value('id');

        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('event_membership_events')
            ->where('id', $historyId)
            ->update(['reason_code' => 'tampered']);
    }

    public function test_guest_cannot_access_event_catalogue(): void
    {
        $this->get(route('events.index'))->assertRedirect(route('login'));
    }

    private function createEvent(User $admin, User $teacher): Event
    {
        return app(EventService::class)->create($admin, [
            'title' => 'Kegiatan Uji',
            'description' => 'Kegiatan untuk pengujian.',
            'starts_at' => null,
            'ends_at' => null,
            'visibility' => 'internal',
            'manager_public_id' => $teacher->public_id,
        ]);
    }

    private function accountWithRole(string $role): User
    {
        $user = User::factory()->create([
            'account_status' => 'pending',
            'activated_at' => null,
        ]);

        $user->forceFill([
            'username' => strtolower($role).$user->getKey(),
            'account_status' => 'active',
            'activated_at' => now(),
        ])->save();

        $user->assignRole($role);

        return $user->fresh();
    }
}
