<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AccountCsvImportService;
use App\Models\User;
use App\Services\AccountActivationService;
use App\Services\AccountProvisioningService;
use App\Services\SchoolIdentityVerificationService;
use App\Support\Access\PermissionNames;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccountAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePermission($request, PermissionNames::USERS_VIEW);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in([
                'pending',
                'active',
                'suspended',
                'disabled',
            ])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = User::query()
            ->with('roles')
            ->orderByDesc('id');

        if (! empty($validated['status'])) {
            $query->where('account_status', $validated['status']);
        }

        if (! empty($validated['search'])) {
            $search = mb_strtolower(trim($validated['search']));
            $query->where(function ($builder) use ($search): void {
                $builder->whereRaw('LOWER(name) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$search}%"]);
            });
        }

        $summary = User::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN account_status = 'active' THEN 1 ELSE 0 END), 0) AS active"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN account_status = 'pending' THEN 1 ELSE 0 END), 0) AS pending"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN account_status IN ('suspended', 'disabled') THEN 1 ELSE 0 END), 0) AS restricted"
            )
            ->first();

        return view('admin.accounts.index', [
            'users' => $query->paginate(20)->withQueryString(),
            'filters' => $validated,
            'summary' => $summary,
        ]);
    }

    public function import(Request $request): View
    {
        $this->authorizePermission($request, PermissionNames::USERS_CREATE);

        return view('admin.accounts.import');
    }

    public function downloadImportTemplate(Request $request): Response
    {
        $this->authorizePermission($request, PermissionNames::USERS_CREATE);

        $path = resource_path('templates/Template_Import_Akun_Galeri_Sekolah.xlsx');

        abort_unless(is_file($path), 404);

        return response()->download(
            $path,
            'Template_Import_Akun_Galeri_Sekolah.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function importCsv(
        Request $request,
        AccountCsvImportService $importer
    ): Response {
        $this->authorizePermission($request, PermissionNames::USERS_CREATE);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $rows = $importer->import($request->user(), $validated['file']);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                return;
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'name',
                'email',
                'account_type',
                'activation_token',
                'token_expires_at',
            ], ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($output, [
                    $this->safeSpreadsheetCell($row['name']),
                    $this->safeSpreadsheetCell($row['email'] ?? ''),
                    $row['account_type'],
                    $row['activation_token'],
                    $row['token_expires_at'],
                ], ';', '"', '\\');
            }

            fclose($output);
        }, 'Token_Aktivasi_Import_Akun_' . now()->format('Ymd_His') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Import-Count' => (string) count($rows),
        ]);
    }

    private function safeSpreadsheetCell(string $value): string
    {
        return preg_match('/^[\t\r ]*[=+\-@]/u', $value) === 1
            ? "'" . $value
            : $value;
    }

    public function store(
        Request $request,
        AccountProvisioningService $provisioning
    ): Response {
        $this->authorizePermission($request, PermissionNames::USERS_CREATE);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $result = $provisioning->provision(
            $request->user(),
            $validated['name'],
            $validated['email'] ?? null
        );

        return response()
            ->view('admin.accounts.activation-token', [
                'user' => $result['user'],
                'token' => $result['activation_token'],
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function show(Request $request, User $user): View
    {
        $this->authorizePermission($request, PermissionNames::USERS_VIEW);

        $user->load('roles');

        $identityHistory = DB::table('school_identity_verifications')
            ->where('user_id', $user->getKey())
            ->orderByDesc('id')
            ->get();

        $effectiveIdentities = [];

        foreach (['teacher', 'student'] as $identityType) {
            $effectiveIdentities[$identityType] = DB::table('school_identity_verifications')
                ->where('user_id', $user->getKey())
                ->where('identity_type', $identityType)
                ->whereIn('status', ['verified', 'revoked'])
                ->orderByDesc('id')
                ->first();
        }

        $statusHistory = DB::table('account_status_events')
            ->where('user_id', $user->getKey())
            ->orderByDesc('id')
            ->get();

        $latestStatusEvent = $statusHistory->first();

        $canSubmitIdentity = in_array(
            $user->account_status,
            ['pending', 'active'],
            true
        ) || (
            $user->account_status === 'suspended'
            && $user->activated_at !== null
            && $latestStatusEvent?->reason_code === 'school_identity_revoked_no_roles'
        );

        $roleHistory = DB::table('user_role_assignment_events as events')
            ->join('roles', 'roles.id', '=', 'events.role_id')
            ->where('events.user_id', $user->getKey())
            ->orderByDesc('events.id')
            ->select('events.*', 'roles.name as role_name')
            ->get();

        return view('admin.accounts.show', compact(
            'user',
            'identityHistory',
            'effectiveIdentities',
            'statusHistory',
            'roleHistory',
            'canSubmitIdentity'
        ));
    }

    public function issueActivationToken(
        Request $request,
        User $user,
        AccountActivationService $activation
    ): Response {
        $this->authorizePermission($request, PermissionNames::USERS_CREATE);

        $token = $activation->issue(
            $user,
            (int) $request->user()->getKey()
        );

        return response()
            ->view('admin.accounts.activation-token', compact('user', 'token'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function submitIdentity(
        Request $request,
        User $user,
        SchoolIdentityVerificationService $verification
    ) {
        $validated = $request->validate([
            'identity_type' => ['required', Rule::in(['teacher', 'student'])],
            'verification_method' => [
                'required',
                Rule::in(config('accounts.verification_methods', [])),
            ],
        ]);

        $verification->submit(
            $user,
            $request->user(),
            $validated['identity_type'],
            $validated['verification_method']
        );

        return to_route('admin.accounts.show', $user)
            ->with('status', 'Pengajuan verifikasi identitas berhasil dicatat.');
    }

    public function reviewIdentity(
        Request $request,
        User $user,
        SchoolIdentityVerificationService $verification
    ) {
        $validated = $request->validate([
            'identity_type' => ['required', Rule::in(['teacher', 'student'])],
            'decision' => ['required', Rule::in(['verified', 'rejected', 'revoked'])],
            'verification_method' => [
                'required',
                Rule::in(config('accounts.verification_methods', [])),
            ],
        ]);

        $verification->review(
            $user,
            $request->user(),
            $validated['identity_type'],
            $validated['decision'],
            $validated['verification_method']
        );

        return to_route('admin.accounts.show', $user)
            ->with('status', 'Keputusan verifikasi berhasil dicatat.');
    }

    private function authorizePermission(
        Request $request,
        string $permission
    ): void {
        abort_unless($request->user()?->can($permission), 403);
    }
}
