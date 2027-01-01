<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\MediaUploadSession;
use App\Services\Media\ChunkedMediaUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class MediaChunkUploadController extends Controller
{
    public function create(
        Request $request,
        Event $event,
        Album $album,
        ChunkedMediaUploadService $uploads
    ): JsonResponse {
        $this->assertUploadAccess($request, $event, $album);

        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'mime_type' => ['required', 'string', 'max:127'],
            'size_bytes' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $session = $uploads->create(
            actor: $request->user(),
            event: $event,
            album: $album,
            filename: $validated['filename'],
            mime: $validated['mime_type'],
            size: (int) $validated['size_bytes'],
            idempotencyKey: $validated['idempotency_key']
        );

        return response()->json(
            $uploads->status($request->user(), $event, $album, $session),
            $session->wasRecentlyCreated ? 201 : 200
        );
    }

    public function show(
        Request $request,
        Event $event,
        Album $album,
        MediaUploadSession $uploadSession,
        ChunkedMediaUploadService $uploads
    ): JsonResponse {
        $this->assertUploadAccess($request, $event, $album);

        return response()->json(
            $uploads->status($request->user(), $event, $album, $uploadSession)
        );
    }

    public function storeChunk(
        Request $request,
        Event $event,
        Album $album,
        MediaUploadSession $uploadSession,
        int $chunkIndex,
        ChunkedMediaUploadService $uploads
    ): JsonResponse {
        $this->assertUploadAccess($request, $event, $album);

        $contents = $request->getContent();

        return response()->json(
            $uploads->storeChunk(
                actor: $request->user(),
                event: $event,
                album: $album,
                session: $uploadSession,
                index: $chunkIndex,
                contents: $contents
            )
        );
    }

    public function complete(
        Request $request,
        Event $event,
        Album $album,
        MediaUploadSession $uploadSession,
        ChunkedMediaUploadService $uploads
    ): JsonResponse {
        $this->assertUploadAccess($request, $event, $album);

        $media = $uploads->complete(
            actor: $request->user(),
            event: $event,
            album: $album,
            session: $uploadSession
        );

        return response()->json([
            'status' => 'completed',
            'media_id' => $media->getKey(),
            'public_id' => $media->public_id,
            'processing_status' => $media->processing_status,
            'message' => 'Upload selesai. Media sedang diproses di background.',
        ]);
    }

    private function assertUploadAccess(
        Request $request,
        Event $event,
        Album $album
    ): void {
        abort_unless((int) $album->event_id === (int) $event->getKey(), 404);
        Gate::forUser($request->user())->authorize(
            'upload',
            [Media::class, $album, $event]
        );
    }
}
