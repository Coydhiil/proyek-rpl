<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class HandoverController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $waitingGiver = Asset::with(['giver:id,name,work_unit', 'receiver:id,name,work_unit'])
            ->where('handover_status', 'menunggu_pemberi')
            ->when($user->role === 'petugas_penyerah', fn ($q) => $q->where('giver_id', $user->id))
            ->latest()
            ->get();

        $waitingReceiver = Asset::with(['giver:id,name,work_unit', 'receiver:id,name,work_unit'])
            ->where('handover_status', 'menunggu_penerima')
            ->when($user->role === 'pegawai_penerima', fn ($q) => $q->where('receiver_id', $user->id))
            ->latest()
            ->get();

        $completed = Asset::with(['giver:id,name,work_unit', 'receiver:id,name,work_unit', 'handover'])
            ->where('handover_status', 'sudah_diserahkan')
            ->latest()
            ->take(10)
            ->get();

        return Inertia::render('SerahTerima/Index', [
            'waitingGiver'    => $waitingGiver,
            'waitingReceiver' => $waitingReceiver,
            'completed'       => $completed,
        ]);
    }

    public function confirmGiver(Request $request, Asset $asset): RedirectResponse
    {
        abort_if(
            $request->user()->role !== 'admin_aset' && $asset->giver_id !== $request->user()->id,
            403,
            'Anda bukan petugas penyerah untuk aset ini.'
        );

        $validated = $request->validate([
            'giver_notes' => ['nullable', 'string', 'max:1000'],
            'photos'      => ['nullable', 'array'],
            'photos.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        DB::transaction(function () use ($asset, $validated, $request) {
            $handover = $asset->handover()->firstOrCreate(['asset_id' => $asset->id]);
            $handover->update([
                'giver_confirmed_at' => now(),
                'giver_notes'        => $validated['giver_notes'] ?? null,
            ]);

            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $index => $photo) {
                    $path = $photo->store("assets/handovers/{$asset->code}", 'public');
                    $asset->media()->create([
                        'uploaded_by' => $request->user()->id,
                        'category'    => 'foto_serah_terima_pemberi',
                        'file_path'   => $path,
                        'caption'     => 'Foto serah terima pemberi ' . ($index + 1),
                    ]);
                }
            }

            $asset->update(['handover_status' => 'menunggu_penerima']);
        });

        return back()->with('success', 'Konfirmasi penyerahan berhasil dicatat.');
    }

    public function confirmReceiver(Request $request, Asset $asset): RedirectResponse
    {
        abort_if(
            $request->user()->role !== 'admin_aset' && $asset->receiver_id !== $request->user()->id,
            403,
            'Anda bukan pegawai penerima untuk aset ini.'
        );

        $validated = $request->validate([
            'item_condition' => ['required', 'in:baik_lengkap,kekurangan_ringan,rusak_tidak_sesuai'],
            'receiver_notes' => ['nullable', 'string', 'max:1000'],
            'photos'         => ['nullable', 'array'],
            'photos.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        DB::transaction(function () use ($asset, $validated, $request) {
            $handover = $asset->handover()->firstOrCreate(['asset_id' => $asset->id]);

            $bastNumber = $handover->bast_number ?? sprintf(
                'BAST/%s/%04d',
                now()->format('Y/m'),
                $asset->id
            );

            $handover->update([
                'receiver_confirmed_at' => now(),
                'item_condition'        => $validated['item_condition'],
                'receiver_notes'        => $validated['receiver_notes'] ?? null,
                'bast_number'           => $bastNumber,
                'bast_generated_at'     => now(),
            ]);

            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $index => $photo) {
                    $path = $photo->store("assets/handovers/{$asset->code}", 'public');
                    $asset->media()->create([
                        'uploaded_by' => $request->user()->id,
                        'category'    => 'foto_serah_terima_penerima',
                        'file_path'   => $path,
                        'caption'     => 'Foto serah terima penerima ' . ($index + 1),
                    ]);
                }
            }

            $asset->update(['handover_status' => 'sudah_diserahkan']);
        });

        return back()->with('success', 'Konfirmasi penerimaan berhasil dicatat. Nomor BAST telah dibuat.');
    }

    public function downloadBast(Asset $asset): Response|RedirectResponse
    {
        $asset->load([
            'giver:id,name,employee_number,position,work_unit',
            'receiver:id,name,employee_number,position,work_unit',
            'media',
            'handover',
        ]);

        if (! $asset->handover?->bast_number) {
            return redirect()->route('handovers.index')
                ->with('error', 'Berita acara belum tersedia sebelum kedua pihak mengonfirmasi.');
        }

        return Inertia::render('SerahTerima/BastPreview', [
            'asset' => $asset,
        ]);
    }
}
