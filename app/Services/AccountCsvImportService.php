<?php

namespace App\\Services;

use App\\Models\\User;
use Illuminate\\Http\\UploadedFile;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Validator;
use Illuminate\\Validation\\ValidationException;

class AccountCsvImportService
{
    private const MAX_ROWS = 100;

    public function __construct(
        private readonly AccountProvisioningService $provisioning,
        private readonly SchoolIdentityVerificationService $verification
    ) {}

    /**
     * Import teacher/student accounts in one transaction.
     *
     * The returned activation tokens are plaintext and must only be sent
     * to the authorized administrator once. They are never persisted here.
     *
     * @return list<array{name: string, email: ?string, account_type: string, activation_token: string, token_expires_at: string}>
     */
    public function import(User $actor, UploadedFile $file): array
    {
        $rows = $this->readAndValidate($file);

        return DB::transaction(function () use ($actor, $rows): array {
            $created = [];

            foreach ($rows as $row) {
                $result = $this->provisioning->provision(
                    $actor,
                    $row['name'],
                    $row['email']
                );

                // Every imported account still enters the normal school
                // identity review workflow. No role is assigned here.
                $this->verification->submit(
                    $result['user'],
                    $actor,
                    $row['account_type'],
                    'school_register'
                );

                $created[] = [
                    'name' => $result['user']->name,
                    'email' => $result['user']->email,
                    'account_type' => $row['account_type'],
                    'activation_token' => $result['activation_token'],
                    'token_expires_at' => now()->addHours(24)->toIso8601String(),
                ];
            }

            return $created;
        }, 3);
    }

    /**
     * @return list<array{name: string, email: ?string, account_type: string}>
     */
    private function readAndValidate(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '\\\\');

            if ($header === false) {
                throw ValidationException::withMessages([
                    'file' => 'File CSV kosong atau tidak memiliki header.',
                ]);
            }

            $header = array_map(
                static fn ($value): string => trim((string) $value),
                $header
            );

            if (isset($header[0])) {
                $header[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', $header[0]) ?? $header[0];
            }

            $header = array_map('strtolower', $header);

            if ($header !== ['name', 'email', 'account_type']) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV harus persis: name,email,account_type. Unduh dan gunakan template resmi.',
                ]);
            }

            $rows = [];
            $errors = [];
            $seenEmails = [];
            $line = 1;

            while (($fields = fgetcsv($handle, null, ',', '"', '\\\\')) !== false) {
                $line++;

                if (
                    count($fields) === 1
                    && trim((string) ($fields[0] ?? '')) === ''
                ) {
                    continue;
                }

                if (count(array_filter(
                    $fields,
                    static fn ($value): bool => trim((string) $value) !== ''
                )) === 0) {
                    continue;
                }

                if (count($fields) !== 3) {
                    $errors[] = "Baris {$line}: setiap baris harus memiliki tepat 3 kolom.";
                    continue;
                }

                $row = [
                    'name' => trim((string) ($fields[0] ?? '')),
                    'email' => mb_strtolower(trim((string) ($fields[1] ?? ''))),
                    'account_type' => mb_strtolower(trim((string) ($fields[2] ?? ''))),
                ];

                if ($row['email'] === '') {
                    $row['email'] = null;
                }

                $validator = Validator::make($row, [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
                    'account_type' => ['required', 'in:teacher,student'],
                ]);

                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $errors[] = "Baris {$line}: {$message}";
                    }
                    continue;
                }

                if ($row['email'] !== null) {
                    if (isset($seenEmails[$row['email']])) {
                        $errors[] = "Baris {$line}: email {$row['email']} muncul lebih dari satu kali dalam file.";
                        continue;
                    }

                    $seenEmails[$row['email']] = true;
                }

                $rows[] = $row;

                if (count($rows) > self::MAX_ROWS) {
                    $errors[] = 'Maksimal 100 akun dapat diimpor dalam satu file.';
                    break;
                }
            }

            if ($rows === [] && $errors === []) {
                $errors[] = 'Tidak ada baris data untuk diimpor.';
            }

            if ($errors !== []) {
                throw ValidationException::withMessages([
                    'file' => implode(' ', $errors),
                ]);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
