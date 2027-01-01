<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Event;
use App\Models\MediaUploadSession;
use App\Models\User;
use App\Services\EventService;
use App\Support\Access\RoleNames;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ResumableMediaUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_super_admin_can_create_a_resumable_upload_and_reserve_storage(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        [$event, $album] = $this->eventAndAlbum($admin);
        $idempotencyKey = (string) Str::uuid();

        $response = $this->actingAs($admin)->postJson(
            route('events.albums.media.uploads.store', [$event, $album]),
            [
                'filename' => 'dokumentasi.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 1024 * 1024,
                'idempotency_key' => $idempotencyKey,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('status', 'uploading')
            ->assertJsonPath('filename', 'dokumentasi.jpg')
            ->assertJsonPath('chunk_size_bytes', 4 * 1024 * 1024)
            ->assertJsonPath('total_chunks', 1)
            ->assertJsonPath('received_chunks', []);

        $session = MediaUploadSession::query()->firstOrFail();

        $this->assertSame($admin->getKey(), $session->uploaded_by_user_id);
        $this->assertSame($event->getKey(), $session->event_id);
        $this->assertSame($album->getKey(), $session->album_id);

        $this->assertDatabaseHas('media_upload_reservations', [
            'id' => $session->reservation_id,
            'uploaded_by_user_id' => $admin->getKey(),
            'album_id' => $album->getKey(),
            'idempotency_key' => $idempotencyKey,
            'status' => 'reserved',
            'original_size_bytes' => 1024 * 1024,
            'reserved_bytes' => (1024 * 1024) + (10 * 1024 * 1024),
        ]);
    }

    public function test_repeating_the_same_upload_request_reuses_the_session_and_reservation(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        [$event, $album] = $this->eventAndAlbum($admin);
        $payload = [
            'filename' => 'dokumentasi.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 2048,
            'idempotency_key' => (string) Str::uuid(),
        ];
        $url = route('events.albums.media.uploads.store', [$event, $album]);

        $first = $this->actingAs($admin)->postJson($url, $payload);
        $first->assertCreated();

        $second = $this->postJson($url, $payload);
        $second->assertOk();

        $this->assertSame(
            $first->json('upload_id'),
            $second->json('upload_id')
        );

        $this->assertDatabaseCount('media_upload_sessions', 1);
        $this->assertDatabaseCount('media_upload_reservations', 1);
    }

    public function test_repeating_a_chunk_is_idempotent_and_acknowledged(): void
    {
        Storage::fake('local');

        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        [$event, $album] = $this->eventAndAlbum($admin);
        $sessionResponse = $this->actingAs($admin)->postJson(
            route('events.albums.media.uploads.store', [$event, $album]),
            [
                'filename' => 'small.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 5,
                'idempotency_key' => (string) Str::uuid(),
            ]
        );

        $sessionResponse->assertCreated();
        $uploadId = $sessionResponse->json('upload_id');

        $chunkUrl = route('events.albums.media.uploads.chunks.store', [
            $event,
            $album,
            $uploadId,
            0,
        ]);

        $first = $this->call(
            'PUT',
            $chunkUrl,
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'],
            'hello'
        );
        $first->assertOk();
        $this->assertSame([0], $first->json('received_chunks'));

        $second = $this->call(
            'PUT',
            $chunkUrl,
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/octet-stream', 'HTTP_ACCEPT' => 'application/json'],
            'hello'
        );
        $second->assertOk();
        $this->assertSame([0], $second->json('received_chunks'));

        $this->assertCount(
            1,
            Storage::disk('local')->allFiles('media/upload-chunks/'.$uploadId)
        );
    }

    public function test_student_without_event_upload_membership_cannot_create_a_session(): void
    {
        $admin = $this->accountWithRole(RoleNames::SUPER_ADMIN);
        $teacher = $this->accountWithRole(RoleNames::TEACHER);
        $student = $this->accountWithRole(RoleNames::STUDENT);
        [$event, $album] = $this->eventAndAlbum($admin, $teacher);

        $this->actingAs($student)
            ->postJson(route('events.albums.media.uploads.store', [$event, $album]), [
                'filename' => 'dokumentasi.jpg',
                'mime_type' => 'image/jpeg',
                'size_bytes' => 1024,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('media_upload_sessions', 0);
        $this->assertDatabaseCount('media_upload_reservations', 0);
    }

    /**
     * @return array{Event, Album}
     */
    private function eventAndAlbum(User $admin, ?User $manager = null): array
    {
        $manager ??= $this->accountWithRole(RoleNames::TEACHER);

        $event = app(EventService::class)->create($admin, [
            'title' => 'Kegiatan Uji Upload',
            'description' => 'Kegiatan untuk pengujian upload bertahap.',
            'starts_at' => null,
            'ends_at' => null,
            'visibility' => 'internal',
            'manager_public_id' => $manager->public_id,
        ]);

        $event->forceFill(['status' => 'open'])->save();

        $album = new Album();
        $album->forceFill([
            'event_id' => $event->getKey(),
            'title' => 'Album Uji Upload',
            'description' => null,
            'status' => 'open',
            'created_by_user_id' => $admin->getKey(),
        ])->save();

        return [$event, $album->fresh()];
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
