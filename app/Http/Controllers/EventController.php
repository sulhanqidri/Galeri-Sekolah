<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\EventMembershipService;
use App\Services\EventService;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $query = Event::query()
            ->with('creator')
            ->withCount([
                'memberships as active_members_count' => fn ($builder) => $builder
                    ->where('status', 'active'),
            ]);

        $canReviewMedia = $request->user()->can(PermissionNames::MEDIA_REVIEW)
            || $request->user()->can(PermissionNames::MEDIA_APPROVE)
            || $request->user()->can(PermissionNames::MEDIA_REJECT);

        if (
            ! $request->user()->can(PermissionNames::EVENTS_CREATE)
            && ! $canReviewMedia
        ) {
            $query->whereHas('memberships', function ($builder) use ($request): void {
                $builder->where('user_id', $request->user()->getKey())
                    ->where('status', 'active');
            });
        }

        $events = $query
            ->orderByRaw('starts_at IS NULL')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('events.index', compact('events'));
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        $teacherCandidates = User::query()
            ->where('account_status', 'active')
            ->whereHas('roles', fn ($builder) => $builder
                ->where('name', RoleNames::TEACHER)
                ->where('guard_name', 'web'))
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'username']);

        return view('events.create', compact('teacherCandidates'));
    }

    public function store(Request $request, EventService $events): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                $start = $request->input('starts_at');
                $startTimestamp = $start ? strtotime((string) $start) : false;
                $endTimestamp = $value ? strtotime((string) $value) : false;

                if ($startTimestamp !== false && $endTimestamp !== false && $endTimestamp < $startTimestamp) {
                    $fail('Waktu selesai harus sama atau setelah waktu mulai.');
                }
            }],
            'visibility' => ['nullable', Rule::in(['internal', 'public'])],
            'manager_public_id' => [
                'required',
                'string',
                'size:26',
                Rule::exists('users', 'public_id'),
            ],
        ]);

        $event = $events->create($request->user(), $validated);

        return to_route('events.show', $event)
            ->with('status', 'Kegiatan berhasil dibuat sebagai draf.');
    }

    public function show(Request $request, Event $event): View
    {
        abort_unless(Gate::allows('view', $event), 404);

        $event->load('creator')->loadCount([
            'memberships as active_members_count' => fn ($builder) => $builder
                ->where('status', 'active'),
        ]);
        $event->setRelation('albums', $event->albums()->with('createdBy')->withCount('media')->get());

        $canManageMembers = Gate::allows('manageMembers', $event);
        $isAdministrator = $request->user()->can(PermissionNames::EVENTS_CREATE);

        if ($canManageMembers) {
            $event->load([
                'memberships.user.roles',
                'memberships.assignedBy',
                'memberships.revokedBy',
            ]);
        }
        $membershipCandidates = collect();

        if ($canManageMembers) {
            $assignedUserIds = $event->memberships()
                ->where('status', 'active')
                ->pluck('user_id');

            $membershipCandidates = User::query()
                ->with('roles')
                ->where('account_status', 'active')
                ->whereNotIn('id', $assignedUserIds)
                ->whereHas('roles', fn ($builder) => $builder
                    ->whereIn('name', [RoleNames::TEACHER, RoleNames::STUDENT])
                    ->where('guard_name', 'web'))
                ->orderBy('name')
                ->get(['id', 'public_id', 'name', 'username']);
        }

        return view('events.show', compact(
            'event',
            'canManageMembers',
            'isAdministrator',
            'membershipCandidates'
        ));
    }

    public function update(
        Request $request,
        Event $event,
        EventService $events
    ): RedirectResponse {
        Gate::authorize('update', $event);

        $rules = [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                $start = $request->input('starts_at');
                $startTimestamp = $start ? strtotime((string) $start) : false;
                $endTimestamp = $value ? strtotime((string) $value) : false;

                if ($startTimestamp !== false && $endTimestamp !== false && $endTimestamp < $startTimestamp) {
                    $fail('Waktu selesai harus sama atau setelah waktu mulai.');
                }
            }],
            'status' => ['required', Rule::in(['draft', 'open', 'closed', 'archived'])],
        ];

        if ($request->user()->can(PermissionNames::EVENTS_CREATE)) {
            $rules['visibility'] = ['required', Rule::in(['internal', 'public'])];
        } else {
            $rules['visibility'] = ['prohibited'];
        }

        $validated = $request->validate($rules);
        $events->update($request->user(), $event, $validated);

        return to_route('events.show', $event)
            ->with('status', 'Informasi kegiatan berhasil diperbarui.');
    }

    public function assignMember(
        Request $request,
        Event $event,
        EventMembershipService $memberships
    ): RedirectResponse {
        Gate::authorize('manageMembers', $event);

        $validated = $request->validate([
            'user_public_id' => [
                'required',
                'string',
                'size:26',
                Rule::exists('users', 'public_id'),
            ],
            'membership_role' => ['required', Rule::in(['manager', 'contributor'])],
        ]);

        $target = User::query()
            ->where('public_id', $validated['user_public_id'])
            ->firstOrFail();

        $memberships->assign(
            $request->user(),
            $event,
            $target,
            $validated['membership_role']
        );

        return to_route('events.show', $event)
            ->with('status', 'Penugasan anggota berhasil dicatat.');
    }

    public function revokeMember(
        Request $request,
        Event $event,
        User $user,
        EventMembershipService $memberships
    ): RedirectResponse {
        Gate::authorize('manageMembers', $event);

        $memberships->revoke($request->user(), $event, $user);

        return to_route('events.show', $event)
            ->with('status', 'Keanggotaan pengguna berhasil dicabut.');
    }
}
