<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class KasirController extends Controller
{
    public function __construct(private CheckoutService $checkoutService) {}

    public function index()
    {
        // Select eksplisit tanpa cost_price agar harga modal tidak pernah terkirim ke kasir
        $products = Product::select(['id', 'code', 'name', 'unit_id', 'selling_price', 'stock'])
            ->with('unit:id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                return [
                    'id'            => $p->id,
                    'code'          => $p->code,
                    'name'          => $p->name,
                    'unit_name'     => $p->unit->name ?? '',
                    'selling_price' => (int) round((float) $p->selling_price),
                    'stock'         => (int) $p->stock,
                ];
            });

        return view('pages.kasir.index', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items'               => ['required', 'array', 'min:1'],
            'items.*.product_id'  => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'    => ['required', 'integer', 'min:1'],
            'payment_method'      => ['required', 'in:tunai,qris,transfer'],
            'amount_received'     => ['nullable', 'numeric', 'min:0'],
            'payment_confirmed'   => ['nullable', 'boolean'],
        ], [
            'items.required' => 'Keranjang Masih Kosong!',
            'items.min'      => 'Keranjang Masih Kosong!',
        ]);

        $transaction = $this->checkoutService->process($validated, $request->user()->id);

        return response()->json([
            'message'     => 'Transaksi Berhasil!',
            'transaction' => [
                'id'                 => $transaction->id,
                'transaction_number' => $transaction->transaction_number,
                'payment_method'     => strtoupper($transaction->payment_method),
                'total'              => (int) round((float) $transaction->total),
                'amount_received'    => $transaction->amount_received !== null ? (int) round((float) $transaction->amount_received) : null,
                'change_amount'      => $transaction->change_amount !== null ? (int) round((float) $transaction->change_amount) : null,
                'transacted_at'      => $transaction->transacted_at->format('d/m/Y H.i'),
                'cashier'            => $transaction->user->name ?? '-',
                'items'              => $transaction->items->map(fn($item) => [
                    'product_name'  => $item->product_name,
                    'unit_name'     => $item->unit_name,
                    'quantity'      => $item->quantity,
                    'selling_price' => (int) round((float) $item->selling_price),
                    'subtotal'      => (int) round((float) $item->subtotal),
                ]),
            ],
        ]);
    }
}