#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/galeri-sekolah"
cd "$APP_DIR"

if [[ ! -f artisan || ! -f app/Support/Access/RoleNames.php ]]; then
  echo "ABORT: direktori aplikasi atau file inti Galeri Sekolah tidak ditemukan."
  exit 1
fi

# Validate the embedded Python patch before creating backups or changing any files.
PATCH_TMP="$(mktemp /tmp/galeri-contributor-patch.XXXXXX.py)"
trap 'rm -f "$PATCH_TMP"' EXIT
awk '''/^[[:space:]]*python3 <<'"'"'PY'"'"'[[:space:]]*$/ { in_patch=1; next } in_patch && /^PY$/ { exit } in_patch { print }''' "$0" > "$PATCH_TMP"
python3 -m py_compile "$PATCH_TMP"
bash -n "$0"

STAMP="$(date +%Y%m%d-%H%M%S)"
BACKUP_DIR="/root/galeri-sekolah-backups/gallery-contributor-${STAMP}"
mkdir -p "$BACKUP_DIR"

FILES=(
  app/Support/Access/RoleNames.php
  database/seeders/RolePermissionSeeder.php
  app/Policies/EventPolicy.php
  app/Policies/AlbumPolicy.php
  app/Http/Controllers/EventController.php
  app/Http/Controllers/AlbumController.php
  app/Services/Media/MediaUploadService.php
  app/Services/EventMembershipService.php
)

for file in "${FILES[@]}"; do
  [[ -f "$file" ]] || { echo "ABORT: file tidak ditemukan: $file"; exit 1; }
  mkdir -p "$BACKUP_DIR/$(dirname "$file")"
  cp -a "$file" "$BACKUP_DIR/$file"
done

echo "Backup dibuat: $BACKUP_DIR"

python3 <<'PY'
from pathlib import Path
import re

root = Path('/var/www/galeri-sekolah')
changes = {}

def get(rel):
    if rel not in changes:
        changes[rel] = (root / rel).read_text()
    return changes[rel]

def put(rel, content):
    changes[rel] = content

def replace_once(rel, old, new, label):
    content = get(rel)
    if new in content:
        return
    count = content.count(old)
    if count != 1:
        raise SystemExit(f"ABORT: pola {label!r} pada {rel} ditemukan {count} kali (butuh tepat 1).")
    put(rel, content.replace(old, new, 1))

def replace_in_method_once(rel, method_signature, next_method_signature, old, new, label):
    content = get(rel)
    if new in content:
        return
    start = content.find(method_signature)
    if start < 0:
        raise SystemExit(f"ABORT: method {method_signature!r} pada {rel} tidak ditemukan.")
    end = content.find(next_method_signature, start + len(method_signature))
    if end < 0:
        raise SystemExit(f"ABORT: batas method berikutnya pada {rel} tidak ditemukan.")
    method = content[start:end]
    count = method.count(old)
    if count != 1:
        raise SystemExit(f"ABORT: pola {label!r} di method target {rel} ditemukan {count} kali (butuh tepat 1).")
    updated_method = method.replace(old, new, 1)
    put(rel, content[:start] + updated_method + content[end:])

# 1) Daftarkan role global yang generik.
rel = 'app/Support/Access/RoleNames.php'
content = get(rel)
if 'GALLERY_CONTRIBUTOR' not in content:
    replace_once(
        rel,
        "    public const STUDENT = 'student';",
        "    public const STUDENT = 'student';\n\n    public const GALLERY_CONTRIBUTOR = 'gallery_contributor';",
        'RoleNames constant',
    )
    replace_once(
        rel,
        '        self::STUDENT,',
        '        self::STUDENT,\n        self::GALLERY_CONTRIBUTOR,',
        'RoleNames ALL list',
    )

# 2) Masukkan role ke peta permission seeder permanen.
rel = 'database/seeders/RolePermissionSeeder.php'
content = get(rel)
if 'RoleNames::GALLERY_CONTRIBUTOR =>' not in content:
    pattern = r"(\s*RoleNames::STUDENT\s*=>\s*\[[\s\S]*?\],\s*\n)"
    match = re.search(pattern, content)
    if not match:
        raise SystemExit("ABORT: entri RoleNames::STUDENT pada RolePermissionSeeder.php tidak ditemukan; tidak menebak struktur seeder.")
    entry = "            RoleNames::GALLERY_CONTRIBUTOR => [\n                PermissionNames::ALBUMS_MANAGE_ASSIGNED,\n                PermissionNames::MEDIA_UPLOAD,\n                PermissionNames::MEDIA_VIEW_OWN_CONTRIBUTIONS,\n            ],\n"
    content = content[:match.end()] + entry + content[match.end():]
    put(rel, content)

# 3) Role kontributor galeri boleh melihat daftar kegiatan, tetapi query daftar tetap dibatasi membership aktif.
replace_once(
    'app/Policies/EventPolicy.php',
    'hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT])',
    'hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT, RoleNames::GALLERY_CONTRIBUTOR])',
    'EventPolicy viewAny roles',
)

# 4) Kandidat penugasan di halaman kegiatan mencakup akun gallery_contributor.
replace_once(
    'app/Http/Controllers/EventController.php',
    "->whereIn('name', [RoleNames::TEACHER, RoleNames::STUDENT])",
    "->whereIn('name', [RoleNames::TEACHER, RoleNames::STUDENT, RoleNames::GALLERY_CONTRIBUTOR])",
    'EventController membership candidates',
)

# 5) Akun gallery_contributor boleh ditugaskan sebagai contributor, tetapi bukan manager.
rel = 'app/Services/EventMembershipService.php'
old_eligible = "            : $target->hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT]);"
new_eligible = "            : $target->hasAnyRole([RoleNames::TEACHER, RoleNames::STUDENT, RoleNames::GALLERY_CONTRIBUTOR]);"
replace_once(rel, old_eligible, new_eligible, 'EventMembershipService contributor eligibility')

# 6) Hanya contributor dengan role akun gallery_contributor yang boleh membuat album.
rel = 'app/Policies/AlbumPolicy.php'
content = get(rel)
if 'RoleNames::GALLERY_CONTRIBUTOR' not in content:
    replace_once(
        rel,
        'use App\\Support\\Access\\PermissionNames;',
        'use App\\Support\\Access\\PermissionNames;\nuse App\\Support\\Access\\RoleNames;',
        'AlbumPolicy RoleNames import',
    )
    old = """        return $user->can(PermissionNames::EVENTS_CREATE)
            || (
                $user->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED)
                && $this->isActiveManager($user, $event)
            );"""
    new = """        return $user->can(PermissionNames::EVENTS_CREATE)
            || (
                $user->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED)
                && $this->isActiveManager($user, $event)
            )
            || (
                $user->hasRole(RoleNames::GALLERY_CONTRIBUTOR)
                && $user->can(PermissionNames::ALBUMS_MANAGE_ASSIGNED)
                && $this->isActiveContributor($user, $event)
            );"""
    replace_in_method_once(
        rel,
        '    public function create(User $user, Event $event): bool',
        '    public function update(User $user, Album $album, Event $event): bool',
        old,
        new,
        'AlbumPolicy create permission',
    )
    helper = """

    private function isActiveContributor(User $user, Event $event): bool
    {
        return EventMembership::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $user->getKey())
            ->where('membership_role', 'contributor')
            ->where('status', 'active')
            ->exists();
    }
"""
    content = get(rel).rstrip()
    if not content.endswith('}'):
        raise SystemExit('ABORT: akhir AlbumPolicy.php tidak dikenali.')
    put(rel, content[:-1] + helper + '\n}\n')

# 7) Album yang dibuat kontributor pada kegiatan open langsung berstatus open,
# sehingga kontributor dapat mengunggah tanpa hak update album milik manager.
replace_once(
    'app/Http/Controllers/AlbumController.php',
    "                'status' => 'draft',\n                'created_by_user_id' => $actor->getKey(),",
    """                'status' => (
                    $actor->hasRole(RoleNames::GALLERY_CONTRIBUTOR)
                    && $lockedEvent->status === 'open'
                    && EventMembership::query()
                        ->where('event_id', $lockedEvent->getKey())
                        ->where('user_id', $actor->getKey())
                        ->where('membership_role', 'contributor')
                        ->where('status', 'active')
                        ->exists()
                ) ? 'open' : 'draft',
                'created_by_user_id' => $actor->getKey(),""",
    'AlbumController contributor album status',
)

# 8) Auto-approval hanya untuk gallery_contributor yang merupakan contributor aktif
# pada kegiatan upload yang sama. ProcessMedia telah menerbitkan media approved setelah pemrosesan siap.
rel = 'app/Services/Media/MediaUploadService.php'
content = get(rel)
start = content.find('                $isSuperAdmin = $lockedActor->hasRole(')
if start < 0:
    raise SystemExit('ABORT: blok penentuan approvalSource pada MediaUploadService tidak ditemukan.')
end = content.find('                $media = Media::query()->create([', start)
if end < 0:
    raise SystemExit('ABORT: akhir blok approvalSource pada MediaUploadService tidak ditemukan.')
old_block = content[start:end]
if '$approvalSource' not in old_block or '$managerMembership' not in old_block:
    raise SystemExit('ABORT: blok approvalSource MediaUploadService berbeda dari yang diharapkan.')
new_block = """                $isSuperAdmin = $lockedActor->hasRole(\\App\\Support\\Access\\RoleNames::SUPER_ADMIN);
                $managerMembership = null;
                $contributorMembership = null;

                if (! $isSuperAdmin && $lockedActor->hasRole(\\App\\Support\\Access\\RoleNames::TEACHER)) {
                    $managerMembership = EventMembership::query()
                        ->where('event_id', $lockedEvent->getKey())
                        ->where('user_id', $lockedActor->getKey())
                        ->where('membership_role', 'manager')
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();
                }

                if (
                    ! $isSuperAdmin
                    && $lockedActor->hasRole(\\App\\Support\\Access\\RoleNames::GALLERY_CONTRIBUTOR)
                ) {
                    $contributorMembership = EventMembership::query()
                        ->where('event_id', $lockedEvent->getKey())
                        ->where('user_id', $lockedActor->getKey())
                        ->where('membership_role', 'contributor')
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();
                }

                $approvalSource = $isSuperAdmin
                    ? 'super_admin'
                    : ($managerMembership !== null
                        ? 'event_manager'
                        : ($contributorMembership !== null
                            ? 'event_contributor_auto_approval'
                            : null));

"""
put(rel, content[:start] + new_block + content[end:])

# Semua pola divalidasi dahulu; baru setelah itu file ditulis.
for rel, content in changes.items():
    (root / rel).write_text(content)

print('Patch kode berhasil diterapkan pada 8 file.')
PY

# Validasi sintaks sebelum menyentuh role atau akun.
for file in "${FILES[@]}"; do
  php -l "$file" >/dev/null || {
    echo "ABORT: sintaks PHP gagal pada $file. Memulihkan file dari backup."
    for restore_file in "${FILES[@]}"; do
      cp -a "$BACKUP_DIR/$restore_file" "$restore_file"
    done
    exit 1
  }
done

echo "Sintaks PHP: PASS"

php artisan optimize:clear
php artisan tinker --execute='
$role = \Spatie\Permission\Models\Role::findOrCreate("gallery_contributor", "web");
$role->syncPermissions([
    "albums.manage.assigned",
    "media.upload",
    "media.view.own_contributions",
]);
app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
dump(["role" => $role->name, "permissions" => $role->permissions()->pluck("name")->sort()->values()]);
'
php artisan permission:cache-reset

# Buat akun dan penugasan hanya sesudah role/permission berhasil disiapkan.
read -r -s -p "Password awal untuk username osis (minimal 12 karakter): " OSIS_PASSWORD
printf '\n'
read -r -s -p "Ulangi password: " OSIS_PASSWORD_CONFIRM
printf '\n'
if [[ "$OSIS_PASSWORD" != "$OSIS_PASSWORD_CONFIRM" ]]; then
  echo "ABORT: konfirmasi password tidak cocok. Kode sudah dipatch; akun belum dibuat."
  exit 1
fi
if [[ ${#OSIS_PASSWORD} -lt 12 ]]; then
  echo "ABORT: password minimal 12 karakter. Kode sudah dipatch; akun belum dibuat."
  exit 1
fi
export OSIS_PASSWORD OSIS_EVENT_ID=2 OSIS_ADMIN_ID=1

php artisan tinker --execute='
$password = getenv("OSIS_PASSWORD");
if (! is_string($password) || strlen($password) < 12) {
    throw new RuntimeException("Password awal tidak valid.");
}

$role = \Spatie\Permission\Models\Role::findOrCreate("gallery_contributor", "web");
$role->syncPermissions([
    "albums.manage.assigned",
    "media.upload",
    "media.view.own_contributions",
]);

$eventId = (int) getenv("OSIS_EVENT_ID");
$adminId = (int) getenv("OSIS_ADMIN_ID");
$event = \App\Models\Event::query()->whereKey($eventId)->where("status", "open")->firstOrFail();
$admin = \App\Models\User::query()->findOrFail($adminId);
if (! $admin->hasRole("super_admin") && ! $admin->can("events.create")) {
    throw new RuntimeException("Akun pemberi penugasan bukan administrator kegiatan yang sah.");
}

$user = DB::transaction(function () use ($password, $role, $admin, $event) {
    $user = \App\Models\User::query()->where("username", "osis")->lockForUpdate()->first();
    if (! $user) {
        $user = new \App\Models\User();
        $user->name = "OSIS";
        $user->email = "osis@galeri.invalid";
        $user->username = "osis";
        $user->account_status = "active";
        $user->activated_at = now();
        $user->password = $password;
        $user->save();
    } elseif (! $user->hasRole("gallery_contributor")) {
        throw new RuntimeException("Username osis sudah dipakai akun dengan role lain; tidak ada perubahan pada akun tersebut.");
    }

    if (! $user->hasRole("gallery_contributor")) {
        $user->assignRole($role);
    }

    $existingMembership = \App\Models\EventMembership::query()
        ->where("event_id", $event->getKey())
        ->where("user_id", $user->getKey())
        ->lockForUpdate()
        ->first();

    if ($existingMembership && $existingMembership->status === "active") {
        if ($existingMembership->membership_role !== "contributor") {
            throw new RuntimeException("Akun osis sudah mempunyai penugasan aktif dengan role lain pada kegiatan ini; tidak diubah.");
        }
    } else {
        app(\App\Services\EventMembershipService::class)->assign(
            $admin,
            $event,
            $user,
            "contributor"
        );
    }

    return $user;
});

app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
$user->refresh();
$membership = \App\Models\EventMembership::query()
    ->where("event_id", $event->getKey())
    ->where("user_id", $user->getKey())
    ->where("status", "active")
    ->firstOrFail();

dump([
    "account_id" => $user->getKey(),
    "username" => $user->username,
    "name" => $user->name,
    "account_status" => $user->account_status,
    "roles" => $user->getRoleNames()->values(),
    "permissions" => $user->getAllPermissions()->pluck("name")->sort()->values(),
    "event_id" => $event->getKey(),
    "event_title" => $event->title,
    "membership_role" => $membership->membership_role,
    "membership_status" => $membership->status,
]);
'

unset OSIS_PASSWORD OSIS_PASSWORD_CONFIRM

echo
echo "SELESAI. Backup kode: $BACKUP_DIR"
echo "Akun osis ditugaskan sebagai contributor hanya pada event ID 2."
echo "Password tidak dicetak dan tidak disimpan ke file oleh skrip ini."
