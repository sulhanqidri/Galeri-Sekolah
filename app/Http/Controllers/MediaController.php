<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Services\Media\MediaModerationService;
use App\Services\Media\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function store(
        Request $request,
        Event $event,
        Album $album,
        MediaUploadService $uploads
    ): RedirectResponse {
        abort_unless((int) $album->event_id === (int) $event->getKey(), 404);
        Gate::authorize('view', $event);

        $validated = $request->validate([
            'file' => ['required', 'file'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $media = $uploads->store(
            actor: $request->user(),
            event: $event,
            album: $album,
            file: $validated['file'],
            idempotencyKey: $validated['idempotency_key']
        );

        return to_route('events.albums.show', [$event, $album])
            ->with(
                'status',
                'File berhasil diunggah dan masuk antrean pemrosesan media.'
            );
    }

    public function review(
        Request $request,
        Event $event,
        Album $album,
        Media $media,
        MediaModerationService $moderation
    ): RedirectResponse {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::authorize('view', $event);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $moderation->decide(
            $request->user(),
            $media,
            $validated['decision']
        );

        return to_route('events.albums.show', [$event, $album])
            ->with(
                'status',
                $validated['decision'] === 'approved'
                    ? 'Media disetujui dan dipublikasikan setelah pemrosesan selesai.'
                    : 'Media ditolak dan tidak akan ditampilkan pada galeri.'
            );
    }

    public function file(
        Request $request,
        Event $event,
        Album $album,
        Media $media,
        string $variant
    ): BinaryFileResponse {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::authorize('view', $event);

        $viewer = $request->user();
        $canReviewAll = Gate::forUser($viewer)->allows('review', $media);

        abort_unless(
            $media->publication_status === 'published'
            || (int) $media->uploaded_by_user_id === (int) $viewer->getKey()
            || $canReviewAll,
            404
        );

        abort_unless($media->processing_status === 'ready', 404);

        $file = match ($variant) {
            'web' => [
                'disk' => $media->web_disk,
                'path' => $media->web_path,
                'mime' => $media->web_mime_type,
            ],
            'thumbnail' => [
                'disk' => $media->thumbnail_disk,
                'path' => $media->thumbnail_path,
                'mime' => 'image/webp',
            ],
            'poster' => [
                'disk' => $media->poster_disk,
                'path' => $media->poster_path,
                'mime' => 'image/jpeg',
            ],
            default => abort(404),
        };

        $diskName = $file['disk'];
        $path = $file['path'];
        $mime = $file['mime'];

        abort_unless(
            $diskName === 'local'
            && is_string($path)
            && is_string($mime)
            && str_starts_with(
                $path,
                'media/derived/'.$media->public_id.'/'
            )
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\'),
            404
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
