<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
     * Plain activation tokens are returned once and are never persisted.
     *
     * @return list<array{name: string, email: ?string, account_type: string, activation_token: string, token_expires_at: string}>
     */
    public function import(User $actor, UploadedFile $file): array
    {
        $rows = $this->readAndValidate($file);
        $contentHash = $this->fingerprint($rows);

        return DB::transaction(function () use ($actor, $rows, $contentHash): array {
            $inserted = DB::table('account_import_batches')->insertOrIgnore([
                'actor_user_id' => $actor->getKey(),
                'content_hash' => $contentHash,
                'row_count' => count($rows),
                'created_at' => now(),
            ]);

            if ($inserted !== 1) {
                throw ValidationException::withMessages([
                    'file' => 'File import ini sudah pernah berhasil diproses. Pengiriman ulang diblokir agar akun tidak terduplikasi. Periksa Manajemen Akun atau unggah file yang berisi akun baru.',
                ]);
            }

            $created = [];

            foreach ($rows as $row) {
                $result = $this->provisioning->provision(
                    $actor,
                    $row['name'],
                    $row['email']
                );

                // Import never assigns a role or activates the account.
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
     * Create an order-independent fingerprint for a normalized import batch.
     *
     * @param  list<array{name: string, email: ?string, account_type: string}>  $rows
     */
    private function fingerprint(array $rows): string
    {
        $canonicalRows = array_map(static function (array $row): array {
            $name = preg_replace('/\s+/u', ' ', trim($row['name'])) ?? trim($row['name']);

            return [
                'name' => mb_strtolower($name),
                'email' => $row['email'],
                'account_type' => $row['account_type'],
            ];
        }, $rows);

        usort(
            $canonicalRows,
            static fn (array $left, array $right): int => strcmp(
                json_encode($left, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                json_encode($right, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
            )
        );

        return hash(
            'sha256',
            json_encode(
                $canonicalRows,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            )
        );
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
            $delimiter = ',';
            $header = fgetcsv($handle, null, $delimiter, '"', '\\');

            if ($header === false) {
                throw ValidationException::withMessages([
                    'file' => 'File CSV kosong atau tidak memiliki header.',
                ]);
            }

            $normalizeHeader = static function (array $values): array {
                $values = array_map(
                    static fn ($value): string => trim((string) $value),
                    $values
                );

                if (isset($values[0])) {
                    $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0]) ?? $values[0];
                }

                return array_map('strtolower', $values);
            };

            $expectedHeader = ['name', 'email', 'account_type'];
            $normalizedHeader = $normalizeHeader($header);

            // Indonesian regional Excel settings commonly use semicolons in CSV files.
            if ($normalizedHeader !== $expectedHeader) {
                rewind($handle);
                $header = fgetcsv($handle, null, ';', '"', '\\');
                $delimiter = ';';
                $normalizedHeader = $header === false
                    ? []
                    : $normalizeHeader($header);
            }

            if ($normalizedHeader !== $expectedHeader) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV harus persis: name,email,account_type. Gunakan template resmi dengan pemisah koma atau titik koma.',
                ]);
            }

            $rows = [];
            $errors = [];
            $seenEmails = [];
            $seenRows = [];
            $line = 1;

            while (($fields = fgetcsv($handle, null, $delimiter, '"', '\\')) !== false) {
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
                    'email' => ['nullable', 'email', 'max:255'],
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
                } else {
                    $normalizedNameForLookup = preg_replace('/\s+/u', ' ', trim($row['name'])) ?? trim($row['name']);

                    $alreadyImportedWithoutEmail = DB::table('school_identity_verifications as verifications')
                        ->join('users', 'users.id', '=', 'verifications.user_id')
                        ->where('verifications.identity_type', $row['account_type'])
                        ->whereNull('users.email')
                        ->whereRaw('LOWER(BTRIM(users.name)) = ?', [mb_strtolower($normalizedNameForLookup)])
                        ->exists();

                    if ($alreadyImportedWithoutEmail) {
                        $errors[] = "Baris {$line}: akun dengan nama dan jenis yang sama sudah tercatat tanpa email. Baris ini diblokir agar tidak membuat akun ganda. Periksa Manajemen Akun terlebih dahulu.";
                        continue;
                    }
                }

                $normalizedName = preg_replace('/\s+/u', ' ', trim($row['name'])) ?? trim($row['name']);
                $rowFingerprint = hash('sha256', json_encode([
                    mb_strtolower($normalizedName),
                    $row['email'],
                    $row['account_type'],
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

                if (isset($seenRows[$rowFingerprint])) {
                    $errors[] = "Baris {$line}: data akun yang sama muncul lebih dari satu kali dalam file.";
                    continue;
                }

                $seenRows[$rowFingerprint] = true;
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
