<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Access\PermissionNames;
use App\Support\Access\RoleNames;
use App\Support\Accounts\UsernamePolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'account:bootstrap-super-admin';

    protected $description = 'Create the initial super administrator securely';

    public function handle(): int
    {
        if (function_exists('posix_geteuid') && posix_geteuid() !== 0) {
            $this->error('Command harus dijalankan melalui runner root.');
            return self::FAILURE;
        }

        if (DB::getDefaultConnection() !== 'pgsql_migrator') {
            $this->error('Default connection harus pgsql_migrator.');
            return self::FAILURE;
        }

        $connection = DB::connection('pgsql_migrator');

        if ($connection->getDriverName() !== 'pgsql') {
            $this->error('Hanya PostgreSQL yang diperbolehkan.');
            return self::FAILURE;
        }

        $identity = $connection->selectOne(
            'SELECT session_user::text AS session_user,
                    current_user::text AS current_user,
                    current_database() AS database'
        );

        if (
            $identity->session_user !== 'galeri_migrator'
            || $identity->current_user !== 'galeri_owner'
            || $identity->database !== 'galeri_sekolah'
        ) {
            $this->error('Identitas koneksi database tidak sesuai.');
            return self::FAILURE;
        }

        $requiredTables = [
            'users',
            'roles',
            'permissions',
            'model_has_roles',
            'role_has_permissions',
            'account_status_events',
            'user_role_assignment_events',
        ];

        foreach ($requiredTables as $table) {
            if (! Schema::hasTable($table)) {
                $this->error("Tabel wajib belum tersedia: {$table}");
                return self::FAILURE;
            }
        }

        foreach (['username', 'account_status', 'activated_at'] as $column) {
            if (! Schema::hasColumn('users', $column)) {
                $this->error("Kolom users.{$column} belum tersedia.");
                return self::FAILURE;
            }
        }

        if (User::query()->exists()) {
            $this->error('Bootstrap ditolak: tabel users tidak kosong.');
            return self::FAILURE;
        }

        $role = Role::query()
            ->where('name', RoleNames::SUPER_ADMIN)
            ->where('guard_name', 'web')
            ->first();

        if (
            $role === null
            || ! $role->hasPermissionTo(PermissionNames::USERS_CREATE, 'web')
        ) {
            $this->error(
                'Role super_admin atau permission users.create belum tersedia. '
                .'Jalankan RolePermissionSeeder terlebih dahulu.'
            );

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama administrator'));

        if ($name === '' || Str::length($name) > 255) {
            $this->error('Nama wajib diisi dan maksimal 255 karakter.');
            return self::FAILURE;
        }

        $username = UsernamePolicy::normalize(
            (string) $this->ask('Username administrator')
        );

        if (! UsernamePolicy::isValid($username)) {
            $this->error(
                'Username tidak memenuhi kebijakan aplikasi atau termasuk username terlarang.'
            );

            return self::FAILURE;
        }

        $password = (string) $this->secret(
            'Password administrator (minimal 8 karakter)'
        );

        $confirmation = (string) $this->secret('Ulangi password');

        if (strlen($password) < 8 || ! hash_equals($password, $confirmation)) {
            $this->error('Password terlalu pendek atau konfirmasi tidak cocok.');
            return self::FAILURE;
        }

        if (! $this->confirm(
            "Buat super administrator dengan username {$username}?",
            false
        )) {
            $this->warn('Bootstrap dibatalkan.');
            return self::FAILURE;
        }

        $userId = DB::connection('pgsql_migrator')->transaction(
            function () use ($name, $username, $password): ?int {
                DB::connection('pgsql_migrator')->select(
                    'SELECT pg_advisory_xact_lock(20261209, 1209)'
                );

                // Periksa kembali setelah lock diperoleh.
                if (User::query()->exists()) {
                    return null;
                }

                $role = Role::query()
                    ->where('name', RoleNames::SUPER_ADMIN)
                    ->where('guard_name', 'web')
                    ->lockForUpdate()
                    ->first();

                if ($role === null) {
                    throw new RuntimeException('Role super_admin tidak ditemukan.');
                }

                $user = new User();

                $user->forceFill([
                    'name' => $name,
                    'username' => $username,
                    'email' => null,
                    'password' => $password,
                    'account_status' => 'active',
                    'activated_at' => now(),
                ]);

                $user->save();
                $user->assignRole($role);
                $user->refresh();

                if (
                    ! $user->hasRole(RoleNames::SUPER_ADMIN)
                    || ! $user->hasPermissionTo(
                        PermissionNames::USERS_CREATE,
                        'web'
                    )
                ) {
                    throw new RuntimeException(
                        'Verifikasi role atau permission administrator gagal.'
                    );
                }

                DB::table('account_status_events')->insert([
                    'user_id' => $user->getKey(),
                    'old_status' => null,
                    'new_status' => 'active',
                    'reason_code' => 'initial_super_admin_bootstrap',
                    'actor_user_id' => null,
                    'created_at' => now(),
                ]);

                DB::table('user_role_assignment_events')->insert([
                    'user_id' => $user->getKey(),
                    'role_id' => $role->getKey(),
                    'event_type' => 'granted',
                    'actor_user_id' => null,
                    'reason_code' => 'initial_super_admin_bootstrap',
                    'created_at' => now(),
                ]);

                return (int) $user->getKey();
            },
            3
        );

        if ($userId === null) {
            $this->error(
                'Bootstrap dibatalkan: pengguna sudah dibuat oleh proses lain.'
            );

            return self::FAILURE;
        }

        $this->info('Super administrator berhasil dibuat.');
        $this->line("User ID: {$userId}");
        $this->line("Username: {$username}");
        $this->line('Status: active');
        $this->line('Role: super_admin');

        return self::SUCCESS;
    }
}
