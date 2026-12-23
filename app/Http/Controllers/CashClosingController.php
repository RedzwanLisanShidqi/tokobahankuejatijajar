<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Services\CashClosingService;
use Illuminate\Http\Request;

class CashClosingController extends Controller
{
    public function __construct(private CashClosingService $cashClosingService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isPemilik = $user->isPemilik();
        $today = now()->toDateString();

        $systemTotals = $this->cashClosingService->getTodaySystemTotals($today);

        $todayClosing = CashClosing::with('details')
            ->whereDate('closing_date', $today)
            ->where('created_by', $user->id)
            ->first();

        // Daftar seluruh laporan tutup kas hanya diambil & ditampilkan untuk Pemilik (Keputusan K5)
        $reports = $isPemilik
            ? CashClosing::with(['creator:id,name,username', 'reviewer:id,name', 'details'])
                ->orderByDesc('closing_date')
                ->orderByDesc('id')
                ->paginate(10)
            : collect();

        return view('pages.tutup-kas.index', compact(
            'systemTotals',
            'todayClosing',
            'reports',
            'isPemilik'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'actual'          => ['required', 'array'],
            'actual.tunai'    => ['required', 'numeric', 'min:0'],
            'actual.qris'     => ['required', 'numeric', 'min:0'],
            'actual.transfer' => ['required', 'numeric', 'min:0'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ], [
            'actual.tunai.required'    => 'Jumlah aktual Tunai wajib diisi.',
            'actual.qris.required'     => 'Jumlah aktual QRIS wajib diisi.',
            'actual.transfer.required' => 'Jumlah aktual Transfer wajib diisi.',
        ]);

        $this->cashClosingService->store($validated, $request->user()->id);

        return redirect()->route('tutup-kas')->with('success', 'Laporan tutup kas hari ini berhasil disimpan!');
    }

    public function markReviewed(Request $request, CashClosing $cashClosing)
    {
        if (!$request->user()->isPemilik()) {
            abort(403);
        }

        $this->cashClosingService->markAsReviewed($cashClosing, $request->user()->id);

        return redirect()->route('tutup-kas')->with('success', "Laporan #{$cashClosing->id} berhasil ditandai sudah diperiksa.");
    }
}