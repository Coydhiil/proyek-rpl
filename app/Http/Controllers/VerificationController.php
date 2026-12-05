<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function index(): Response
    {
        $pendingVerification = Asset::with(['creator:id,name', 'media'])
            ->where('data_status', 'baru_dimasukkan')
            ->latest()
            ->get();

        $pendingPublication = Asset::with(['creator:id,name', 'verifier:id,name', 'handover'])
            ->where('data_status', 'terverifikasi')
            ->latest()
            ->get();

        return Inertia::render('Verifikasi/Index', [
            'pendingVerification' => $pendingVerification,
            'pendingPublication'  => $pendingPublication,
        ]);
    }

    public function verify(Request $request, Asset $asset): RedirectResponse
    {
        abort_if($request->user()->role !== 'admin_aset', 403);

        $validated = $request->validate([
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $asset->update([
            'data_status'        => 'terverifikasi',
            'verification_notes' => $validated['verification_notes'] ?? null,
            'verified_by'        => $request->user()->id,
        ]);

        return back()->with('success', 'Data aset berhasil diverifikasi.');
    }

    public function publish(Request $request, Asset $asset): RedirectResponse
    {
        abort_if($request->user()->role !== 'admin_aset', 403);

        if ($asset->data_status !== 'terverifikasi') {
            return back()->with('error', 'Aset harus diverifikasi terlebih dahulu sebelum dipublikasikan.');
        }

        $asset->update([
            'data_status'  => 'disetujui_publik',
            'published_at' => now(),
        ]);

        return back()->with('success', 'Data aset disetujui untuk publikasi di portal masyarakat.');
    }
}
