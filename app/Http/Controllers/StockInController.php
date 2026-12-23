<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockInController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('unit:id,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'unit_id', 'stock']);

        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        $query = StockIn::with(['product.unit:id,name', 'supplier:id,name']);

        if ($request->filled('search')) {
            $q = trim($request->search);
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('product', fn($p) => $p->where('name', 'ilike', "%{$q}%")->orWhere('code', 'ilike', "%{$q}%"))
                    ->orWhereHas('supplier', fn($s) => $s->where('name', 'ilike', "%{$q}%"));
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('received_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('received_at', '<=', $request->end_date);
        }

        if ($request->input('sort') === 'oldest') {
            $query->orderBy('received_at', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderBy('received_at', 'desc')->orderBy('id', 'desc');
        }

        $stockIns = $query->paginate(20)->withQueryString();

        return view('pages.barang-masuk.index', compact('products', 'suppliers', 'stockIns'));
    }

    public function store(Request $request)
    {
        $isPemilik = $request->user()->isPemilik();

        $rules = [
            'product_id'    => ['required', 'exists:products,id'],
            'supplier_name' => ['required', 'string', 'max:120'],
            'quantity'      => ['required', 'integer', 'min:1'],
        ];

        if ($isPemilik) {
            $rules['cost_price'] = ['nullable', 'numeric', 'min:0'];
        }

        $validated = $request->validate($rules, [
            'product_id.required'    => 'Silakan pilih barang dari daftar.',
            'supplier_name.required' => 'Nama supplier wajib diisi.',
            'quantity.required'      => 'Jumlah barang masuk wajib diisi.',
            'quantity.min'           => 'Jumlah barang masuk minimal 1.',
        ]);

        DB::transaction(function () use ($validated, $isPemilik, $request) {
            $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

            $supplierName = trim($validated['supplier_name']);
            $supplier = Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($supplierName)])->first();
            if (!$supplier) {
                $supplier = Supplier::create(['name' => $supplierName]);
            }

            $costPrice = ($isPemilik && isset($validated['cost_price']) && $validated['cost_price'] !== '')
                ? (int) round((float) $validated['cost_price'])
                : null;

            $qty = (int) $validated['quantity'];
            $stockBefore = (int) $product->stock;
            $stockAfter  = $stockBefore + $qty;
            $now = now();

            $stockIn = StockIn::create([
                'product_id'  => $product->id,
                'supplier_id' => $supplier->id,
                'created_by'  => $request->user()->id,
                'quantity'    => $qty,
                'cost_price'  => $costPrice,
                'received_at' => $now,
            ]);

            $productUpdate = ['stock' => $stockAfter];
            if ($costPrice !== null) {
                $productUpdate['cost_price'] = $costPrice;
            }
            $product->update($productUpdate);

            StockMovement::create([
                'product_id'     => $product->id,
                'created_by'     => $request->user()->id,
                'type'           => 'barang_masuk',
                'quantity'       => $qty,
                'stock_before'   => $stockBefore,
                'stock_after'    => $stockAfter,
                'reference_type' => 'stock_ins',
                'reference_id'   => $stockIn->id,
                'created_at'     => $now,
            ]);
        });

        return redirect()->route('barang-masuk')->with('success', 'Barang masuk berhasil disimpan!');
    }

    public function updateCostPrice(Request $request, StockIn $stockIn)
    {
        $validated = $request->validate([
            'cost_price' => ['required', 'numeric', 'min:0'],
        ]);

        $costPrice = (int) round((float) $validated['cost_price']);

        DB::transaction(function () use ($stockIn, $costPrice) {
            $stockIn->update(['cost_price' => $costPrice]);

            $latestStockInId = StockIn::where('product_id', $stockIn->product_id)
                ->orderByDesc('received_at')
                ->orderByDesc('id')
                ->value('id');

            if ($latestStockInId === $stockIn->id) {
                Product::where('id', $stockIn->product_id)->update(['cost_price' => $costPrice]);
            }

            TransactionItem::where('product_id', $stockIn->product_id)
                ->whereNull('cost_price')
                ->update(['cost_price' => $costPrice]);
        });

        return redirect()->route('barang-masuk')->with('success', 'Harga modal berhasil dilengkapi!');
    }
}
