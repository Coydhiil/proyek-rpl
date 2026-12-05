<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicAssetController extends Controller
{
    public function home(): Response
    {
        $stats = [
            'total_assets'          => Asset::published()->count(),
            'total_value'           => (float) Asset::published()->sum('total_value'),
            'handed_over_count'     => Asset::published()->where('handover_status', 'sudah_diserahkan')->count(),
            'recipient_units_count' => Asset::published()->distinct('recipient_unit')->count('recipient_unit'),
        ];

        $latestAssets = Asset::published()
            ->latest('published_at')
            ->take(6)
            ->get([
                'id',
                'code',
                'record_type',
                'item_name',
                'quantity',
                'total_value',
                'usage_purpose',
                'recipient_unit',
                'handover_status',
                'published_at',
            ]);

        return Inertia::render('Publik/Home', [
            'stats'        => $stats,
            'latestAssets' => $latestAssets,
        ]);
    }

    public function index(Request $request): Response
    {
        $assets = Asset::published()
            ->when($request->search, fn ($q, $search) => $q->where('item_name', 'like', "%{$search}%"))
            ->when($request->unit, fn ($q, $unit) => $q->where('recipient_unit', $unit))
            ->when($request->handover_status, fn ($q, $status) => $q->where('handover_status', $status))
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Asset $asset) => [
                'id'              => $asset->id,
                'code'            => $asset->code,
                'record_type'     => $asset->record_type,
                'item_name'       => $asset->item_name,
                'quantity'        => $asset->quantity,
                'total_value'     => $asset->total_value,
                'usage_purpose'   => $asset->usage_purpose,
                'recipient_unit'  => $asset->recipient_unit,
                'handover_status' => $asset->handover_status,
            ]);

        $units = Asset::published()->distinct()->pluck('recipient_unit');

        return Inertia::render('Publik/Index', [
            'assets'  => $assets,
            'units'   => $units,
            'filters' => $request->only(['search', 'unit', 'handover_status']),
        ]);
    }

    public function show(Asset $asset): Response
    {
        abort_if($asset->data_status !== 'disetujui_publik', 404);

        $asset->load([
            'giver:id,name,work_unit', // NIP (employee_number) sengaja tidak dimuat
            'receiver:id,name,work_unit',
            'handover:id,asset_id,giver_confirmed_at,receiver_confirmed_at,item_condition,bast_number,bast_generated_at',
            'media' => fn ($q) => $q->where('category', 'foto_barang'), // Hanya foto barang, bukan foto wajah/serah terima
        ]);

        return Inertia::render('Publik/Show', [
            'asset' => $asset,
        ]);
    }
}
