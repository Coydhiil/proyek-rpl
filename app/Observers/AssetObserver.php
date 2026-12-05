<?php

namespace App\Observers;

use App\Models\Asset;
use App\Models\AuditLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class AssetObserver
{
    public function created(Asset $asset): void
    {
        $userId = Auth::id() ?? $asset->created_by;

        AuditLog::create([
            'asset_id' => $asset->id,
            'user_id' => $userId,
            'action' => 'create',
            'description' => "Mencatat {$asset->record_type} baru: {$asset->item_name}",
            'old_values' => null,
            'new_values' => Arr::except($asset->getAttributes(), ['id', 'created_at', 'updated_at']),
        ]);
    }

    public function updated(Asset $asset): void
    {
        $changes = Arr::except($asset->getChanges(), ['updated_at']);

        if (empty($changes)) {
            return;
        }

        $oldValues = [];
        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $asset->getOriginal($key);
        }

        $action = match (true) {
            isset($changes['data_status']) && $changes['data_status'] === 'terverifikasi' => 'verify',
            isset($changes['data_status']) && $changes['data_status'] === 'disetujui_publik' => 'publish',
            isset($changes['handover_status']) => 'handover_confirm',
            default => 'update',
        };

        $description = match ($action) {
            'verify' => 'Memverifikasi kelengkapan data dan dokumen aset',
            'publish' => 'Menyetujui publikasi data ke portal masyarakat',
            'handover_confirm' => "Memperbarui status serah terima menjadi {$asset->handover_status}",
            default => 'Memperbarui rincian data aset',
        };

        AuditLog::create([
            'asset_id' => $asset->id,
            'user_id' => Auth::id() ?? $asset->created_by,
            'action' => $action,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $changes,
        ]);
    }


    /**
     * Handle the Asset "deleted" event.
     */
    public function deleted(Asset $asset): void
    {
        //
    }

    /**
     * Handle the Asset "restored" event.
     */
    public function restored(Asset $asset): void
    {
        //
    }

    /**
     * Handle the Asset "force deleted" event.
     */
    public function forceDeleted(Asset $asset): void
    {
        //
    }
}
