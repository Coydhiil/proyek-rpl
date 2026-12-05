<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(Request $request): Response
    {
        $assets = Asset::with(['giver:id,name,work_unit', 'receiver:id,name,work_unit'])
            ->when($request->status, fn ($q, $status) => $q->where('data_status', $status))
            ->when($request->type, fn ($q, $type) => $q->where('record_type', $type))
            ->when($request->search, fn ($q, $search) => $q->where('item_name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Aset/Index', [
            'assets'  => $assets,
            'filters' => $request->only(['status', 'type', 'search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Aset/Create', [
            'employees' => User::select('id', 'name', 'employee_number', 'position', 'work_unit')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'record_type'    => ['required', 'in:pengadaan,inventaris'],
            'item_name'      => ['required', 'string', 'max:255'],
            'quantity'       => ['required', 'integer', 'min:1'],
            'unit_price'     => ['required', 'numeric', 'min:0'],
            'recorded_date'  => ['required', 'date'],
            'budget_source'  => ['nullable', 'string', 'max:255'],
            'usage_purpose'  => ['required', 'string'],
            'recipient_unit' => ['required', 'string', 'max:255'],
            'giver_id'       => ['required', 'exists:users,id'],
            'receiver_id'    => ['required', 'exists:users,id', 'different:giver_id'],
            'photos'         => ['required', 'array', 'min:1'],
            'photos.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $asset = Asset::create([
                ...Arr::except($validated, ['photos']),
                'code'       => 'AST-' . now()->format('Y') . '-' . strtoupper(Str::random(5)),
                'created_by' => $request->user()->id,
            ]);

            $asset->handover()->create();

            foreach ($request->file('photos') as $index => $photo) {
                $path = $photo->store('assets/photos', 'public');
                $asset->media()->create([
                    'uploaded_by' => $request->user()->id,
                    'category'    => 'foto_barang',
                    'file_path'   => $path,
                    'caption'     => 'Foto ' . ($index + 1),
                ]);
            }
        });

        return redirect()->route('assets.index')->with('success', 'Data aset berhasil dicatat.');
    }

    public function show(Asset $asset): Response
    {
        $asset->load([
            'giver:id,name,employee_number,position,work_unit',
            'receiver:id,name,employee_number,position,work_unit',
            'creator:id,name',
            'verifier:id,name',
            'media',
            'handover',
            'auditLogs.user:id,name',
        ]);

        return Inertia::render('Aset/Show', [
            'asset' => $asset,
        ]);
    }

    public function edit(Asset $asset): Response|RedirectResponse
    {
        if ($asset->data_status === 'disetujui_publik') {
            return back()->with('error', 'Data yang sudah disetujui publik tidak dapat diubah.');
        }

        $asset->load('media');

        return Inertia::render('Aset/Edit', [
            'asset'     => $asset,
            'employees' => User::select('id', 'name', 'employee_number', 'position', 'work_unit')->get(),
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        if ($asset->data_status === 'disetujui_publik') {
            return back()->with('error', 'Data yang sudah disetujui publik tidak dapat diubah.');
        }

        $validated = $request->validate([
            'record_type'    => ['required', 'in:pengadaan,inventaris'],
            'item_name'      => ['required', 'string', 'max:255'],
            'quantity'       => ['required', 'integer', 'min:1'],
            'unit_price'     => ['required', 'numeric', 'min:0'],
            'recorded_date'  => ['required', 'date'],
            'budget_source'  => ['nullable', 'string', 'max:255'],
            'usage_purpose'  => ['required', 'string'],
            'recipient_unit' => ['required', 'string', 'max:255'],
            'giver_id'       => ['required', 'exists:users,id'],
            'receiver_id'    => ['required', 'exists:users,id', 'different:giver_id'],
            'photos'         => ['nullable', 'array'],
            'photos.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        DB::transaction(function () use ($validated, $request, $asset) {
            $asset->update(Arr::except($validated, ['photos']));

            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $index => $photo) {
                    $path = $photo->store('assets/photos', 'public');
                    $asset->media()->create([
                        'uploaded_by' => $request->user()->id,
                        'category'    => 'foto_barang',
                        'file_path'   => $path,
                        'caption'     => 'Foto tambahan ' . ($index + 1),
                    ]);
                }
            }
        });

        return redirect()->route('assets.show', $asset)->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        if ($asset->data_status !== 'baru_dimasukkan') {
            return back()->with('error', 'Hanya data berstatus "Baru Dimasukkan" yang dapat dihapus.');
        }

        foreach ($asset->media as $media) {
            Storage::disk('public')->delete($media->file_path);
        }

        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Data aset berhasil dihapus.');
    }
}
