<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventMembership;
use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AlbumController extends Controller
{
    public function show(Event $event, Album $album): View
    {
        abort_unless((int) $album->event_id === (int) $event->getKey(), 404);
        Gate::authorize('view', $event);

        $album->load(['event', 'createdBy']);

        $viewer = request()->user();
        $isActiveEventManager = $viewer->account_status === 'active'
            && $viewer->hasRole(RoleNames::TEACHER)
            && EventMembership::query()
                ->where('event_id', $event->getKey())
                ->where('user_id', $viewer->getKey())
                ->where('membership_role', 'manager')
                ->where('status', 'active')
                ->exists();

        $canReviewAll = $viewer->hasRole(RoleNames::SUPER_ADMIN)
            || $viewer->can(PermissionNames::MEDIA_REVIEW)
            || $viewer->can(PermissionNames::MEDIA_APPROVE)
            || $viewer->can(PermissionNames::MEDIA_REJECT)
            || $isActiveEventManager;

        $mediaQuery = $album->media()->with('uploadedBy');

        if (! $canReviewAll) {
            $mediaQuery->where(function ($query) use ($viewer): void {
                $query->where('publication_status', 'published')
                    ->orWhere('uploaded_by_user_id', $viewer->getKey());
            });
        }

        $mediaItems = $mediaQuery->paginate(24);

        return view('albums.show', compact('event', 'album', 'mediaItems'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        Gate::authorize('create', [Album::class, $event]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        return DB::transaction(function () use ($request, $event, $validated): RedirectResponse {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(in_array($lockedEvent->status, ['draft', 'open'], true), 409);

            $actor = User::query()
                ->whereKey($request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('create', [Album::class, $lockedEvent]);

            $lockedEvent->albums()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => 'draft',
                'created_by_user_id' => $actor->getKey(),
            ]);

            return to_route('events.show', $lockedEvent)
                ->with('status', 'Album berhasil dibuat sebagai draf.');
        });
    }

    public function update(
        Request $request,
        Event $event,
        Album $album
    ): RedirectResponse {
        abort_unless($album->event_id === $event->getKey(), 404);
        Gate::authorize('update', [$album, $event]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['draft', 'open', 'closed', 'archived'])],
        ]);

        return DB::transaction(function () use (
            $request,
            $event,
            $album,
            $validated
        ): RedirectResponse {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedEvent->status !== 'archived', 409);

            $lockedAlbum = Album::query()
                ->whereKey($album->getKey())
                ->where('event_id', $lockedEvent->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $actor = User::query()
                ->whereKey($request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('update', [$lockedAlbum, $lockedEvent]);

            if ($validated['status'] === 'open' && $lockedEvent->status !== 'open') {
                throw ValidationException::withMessages([
                    'status' => 'Album hanya dapat dibuka ketika kegiatan berstatus Terbuka.',
                ]);
            }

            $lockedAlbum->fill([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'],
            ])->save();

            return to_route('events.show', $lockedEvent)
                ->with('status', 'Informasi album berhasil diperbarui.');
        });
    }
}
