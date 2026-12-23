<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();

        if ($user->isPemilik()) {
            $totalSalesToday = Transaction::whereDate('transacted_at', $today)
                ->where('status', 'selesai')
                ->sum('total');

            $transactionsTodayCount = Transaction::whereDate('transacted_at', $today)
                ->where('status', 'selesai')
                ->count();

            $grossProfitToday = DB::table('v_transaction_profit')
                ->whereDate('transacted_at', $today)
                ->where('items_missing_cost', 0)
                ->sum('gross_profit');

            $latestTransactions = Transaction::whereDate('transacted_at', $today)
                ->where('status', 'selesai')
                ->latest('transacted_at')
                ->take(10)
                ->get();

            return view('pages.dashboard.pemilik', compact(
                'totalSalesToday',
                'grossProfitToday',
                'transactionsTodayCount',
                'latestTransactions'
            ));
        }

        $lowStockProducts = Product::whereColumn('stock', '<=', 'min_stock')
            ->where('is_active', true)
            ->orderBy('stock', 'asc')
            ->get();

        $transactionsTodayCount = Transaction::where('user_id', $user->id)
            ->whereDate('transacted_at', $today)
            ->where('status', 'selesai')
            ->count();

        $latestTransactions = Transaction::where('user_id', $user->id)
            ->latest('transacted_at')
            ->take(5)
            ->get();

        return view('pages.dashboard.pegawai', compact(
            'transactionsTodayCount',
            'latestTransactions',
            'lowStockProducts'
        ));
    }
}
