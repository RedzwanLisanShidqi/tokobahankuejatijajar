<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewAll = $user->isPemilik() || config('jatijajar.pegawai_lihat_semua_transaksi', false);

        $query = Transaction::with('user:id,name');

        if (!$canViewAll) {
            $query->where('user_id', $user->id);
        } elseif ($filterUserId = $request->input('user_id')) {
            $query->where('user_id', $filterUserId);
        }

        // Filter tanggal mulai & akhir
        if ($startDate = $request->input('start_date')) {
            $query->whereDate('transacted_at', '>=', $startDate);
        }
        if ($endDate = $request->input('end_date')) {
            $query->whereDate('transacted_at', '<=', $endDate);
        }

        // Filter metode pembayaran
        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        // Pencarian nomor transaksi
        if ($search = $request->input('search')) {
            $query->where('transaction_number', 'ilike', "%{$search}%");
        }

        // Urutkan (default terbaru)
        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->orderBy('transacted_at', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderBy('transacted_at', 'desc')->orderBy('id', 'desc');
        }

        $transactions = $query->paginate(15)->withQueryString();
        $users = $canViewAll ? User::orderBy('name')->get(['id', 'name']) : collect();

        return view('pages.riwayat.index', compact('transactions', 'users', 'canViewAll'));
    }

    public function show(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        $canViewAll = $user->isPemilik() || config('jatijajar.pegawai_lihat_semua_transaksi', false);

        if (!$canViewAll && $transaction->user_id !== $user->id) {
            abort(403, 'Anda tidak berhak melihat transaksi ini.');
        }

        // Select eksplisit tanpa cost_price
        $transaction->load([
            'user:id,name',
            'items:id,transaction_id,product_name,unit_name,quantity,selling_price,subtotal',
        ]);

        return response()->json([
            'id'                 => $transaction->id,
            'transaction_number' => $transaction->transaction_number,
            'payment_method'     => ucfirst($transaction->payment_method),
            'payment_method_raw' => $transaction->payment_method,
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
        ]);
    }
}