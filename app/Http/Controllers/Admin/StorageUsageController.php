<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaUploadReservation;
use App\Models\MediaStorageQuota;
use App\Models\StorageQuotaHistory;
use App\Services\Operations\ServerDiskUsageMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StorageUsageController extends Controller
{
    private const BYTES_PER_GIB = 1_073_741_824;

    public function index(ServerDiskUsageMonitor $diskMonitor): View
    {
        $serverDisk = $diskMonitor->inspect();

        $quota = MediaStorageQuota::query()
            ->where('scope_key', 'application')
            ->firstOrFail();

        $mediaCounts = DB::table('media')
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) AS total_media')
            ->selectRaw("COUNT(*) FILTER (WHERE media_type = 'image') AS image_count")
            ->selectRaw("COUNT(*) FILTER (WHERE media_type = 'video') AS video_count")
            ->selectRaw("COUNT(*) FILTER (WHERE processing_status IN ('pending', 'processing')) AS processing_count")
            ->selectRaw("COUNT(*) FILTER (WHERE processing_status = 'failed') AS failed_count")
            ->first();

        // Only committed reservations contribute to the used-byte breakdown.
        // Pending work is represented by reserved_bytes in the quota summary.
        $storedBreakdown = DB::table('media as media')
            ->join('media_upload_reservations as reservations', 'reservations.media_id', '=', 'media.id')
            ->whereNull('media.deleted_at')
            ->where('reservations.status', 'committed')
            ->selectRaw("
                COALESCE(SUM(
                    CASE WHEN media.media_type = 'image'
                    THEN media.original_size_bytes + media.derived_size_bytes
                    ELSE 0 END
                ), 0) AS image_bytes
            ")
            ->selectRaw("
                COALESCE(SUM(
                    CASE WHEN media.media_type = 'video'
                    THEN media.original_size_bytes + media.derived_size_bytes
                    ELSE 0 END
                ), 0) AS video_bytes
            ")
            ->first();

        $activeReservations = MediaUploadReservation::query()
            ->whereIn('status', ['reserved', 'processing'])
            ->count();

        $history = StorageQuotaHistory::query()
            ->with('actor:id,name')
            ->orderByDesc('id')
            ->paginate(10);

        $quotaBytes = (int) $quota->quota_bytes;
        $usedBytes = (int) $quota->used_bytes;
        $reservedBytes = (int) $quota->reserved_bytes;
        $allocatedBytes = $usedBytes + $reservedBytes;
        $remainingBytes = max(0, $quotaBytes - $allocatedBytes);
        $usagePercentage = $quotaBytes > 0
            ? min(100, ($allocatedBytes / $quotaBytes) * 100)
            : 100;

        $usageState = match (true) {
            $usagePercentage >= 90 => 'critical',
            $usagePercentage >= 80 => 'warning',
            default => 'normal',
        };

        return view('admin.storage.index', [
            'quota' => $quota,
            'serverDisk' => $serverDisk,
            'serverDiskTotalLabel' => $serverDisk['available']
                ? $this->formatBytes((int) $serverDisk['total_bytes'])
                : null,
            'serverDiskUsedLabel' => $serverDisk['available']
                ? $this->formatBytes((int) $serverDisk['used_bytes'])
                : null,
            'serverDiskFreeLabel' => $serverDisk['available']
                ? $this->formatBytes((int) $serverDisk['free_bytes'])
                : null,
            'quotaGib' => number_format($quotaBytes / self::BYTES_PER_GIB, 2, '.', ''),
            'quotaLabel' => $this->formatBytes($quotaBytes),
            'usedLabel' => $this->formatBytes($usedBytes),
            'reservedLabel' => $this->formatBytes($reservedBytes),
            'remainingLabel' => $this->formatBytes($remainingBytes),
            'imageBytesLabel' => $this->formatBytes((int) $storedBreakdown->image_bytes),
            'videoBytesLabel' => $this->formatBytes((int) $storedBreakdown->video_bytes),
            'imageCount' => (int) $mediaCounts->image_count,
            'videoCount' => (int) $mediaCounts->video_count,
            'totalMedia' => (int) $mediaCounts->total_media,
            'processingCount' => (int) $mediaCounts->processing_count,
            'failedCount' => (int) $mediaCounts->failed_count,
            'activeReservations' => $activeReservations,
            'usagePercentage' => $usagePercentage,
            'usageState' => $usageState,
            'history' => $history,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quota_gib' => ['required', 'numeric', 'min:0.01', 'max:1024'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'quota_gib.required' => 'Kapasitas baru wajib diisi.',
            'quota_gib.numeric' => 'Kapasitas harus berupa angka.',
            'quota_gib.min' => 'Kapasitas minimal 0,01 GiB.',
            'quota_gib.max' => 'Kapasitas maksimal yang dapat diatur adalah 1.024 GiB.',
            'reason.required' => 'Alasan perubahan wajib diisi.',
            'reason.min' => 'Alasan perubahan minimal 5 karakter.',
            'reason.max' => 'Alasan perubahan maksimal 500 karakter.',
        ]);

        $requestedBytes = (int) round(
            (float) $validated['quota_gib'] * self::BYTES_PER_GIB
        );

        if ($requestedBytes <= 0) {
            throw ValidationException::withMessages([
                'quota_gib' => 'Kapasitas baru tidak valid.',
            ]);
        }

        $changed = DB::transaction(function () use ($request, $validated, $requestedBytes): bool {
            // Upload reservations lock this same row, preventing a quota update
            // from racing with an upload admission decision.
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $previousBytes = (int) $quota->quota_bytes;
            $committedAndReservedBytes = (int) $quota->used_bytes
                + (int) $quota->reserved_bytes;

            if ($requestedBytes < $committedAndReservedBytes) {
                throw ValidationException::withMessages([
                    'quota_gib' => 'Kapasitas baru tidak boleh lebih kecil dari storage terpakai ditambah reservasi aktif ('
                        .$this->formatBytes($committedAndReservedBytes).').',
                ]);
            }

            if ($requestedBytes === $previousBytes) {
                return false;
            }

            StorageQuotaHistory::query()->create([
                'actor_user_id' => $request->user()->getKey(),
                'actor_name' => $request->user()->name,
                'previous_quota_bytes' => $previousBytes,
                'new_quota_bytes' => $requestedBytes,
                'reason' => trim($validated['reason']),
                'created_at' => now(),
            ]);

            $quota->quota_bytes = $requestedBytes;
            $quota->save();

            return true;
        }, 3);

        return to_route('admin.storage.index')->with(
            'status',
            $changed
                ? 'Kapasitas penyimpanan berhasil diperbarui.'
                : 'Kapasitas penyimpanan tidak berubah.'
        );
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= self::BYTES_PER_GIB) {
            return number_format($bytes / self::BYTES_PER_GIB, 2).' GiB';
        }

        if ($bytes >= 1_048_576) {
            return number_format($bytes / 1_048_576, 2).' MiB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KiB';
        }

        return $bytes.' B';
    }
}
