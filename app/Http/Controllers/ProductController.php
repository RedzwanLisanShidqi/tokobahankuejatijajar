<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $isPemilik = $request->user()->isPemilik();

        // Kolom yang di-select dibedakan ketat: pegawai TIDAK PERNAH menerima cost_price
        $columns = [
            'id', 'code', 'name', 'category_id', 'unit_id',
            'selling_price', 'stock', 'min_stock', 'expiry_date', 'is_active'
        ];
        if ($isPemilik) {
            $columns[] = 'cost_price';
        }

        $query = Product::select($columns)->with(['category', 'unit']);

        // Pencarian nama atau kode
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('code', 'ilike', "%{$search}%");
            });
        }

        // Filter kategori
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Filter status aktif/nonaktif
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter kondisi stok
        $stockCondition = $request->input('stock_condition') ?: $request->input('stock_status');
        if ($stockCondition) {
            if ($stockCondition === 'habis') {
                $query->where('stock', '<=', 0);
            } elseif (in_array($stockCondition, ['menipis', 'hampir_habis'], true)) {
                $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
            } elseif ($stockCondition === 'aman') {
                $query->where('is_active', true)->whereColumn('stock', '>', 'min_stock');
            } elseif ($stockCondition === 'tersedia') {
                $query->whereColumn('stock', '>', 'min_stock');
            }
        }

        // Urutkan
        $sort = $request->input('sort', 'name_asc');
        match ($sort) {
            'name_desc'  => $query->orderBy('name', 'desc'),
            'stock_asc'  => $query->orderBy('stock', 'asc'),
            'stock_desc' => $query->orderBy('stock', 'desc'),
            default      => $query->orderBy('name', 'asc'),
        };

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('pages.barang.index', compact('products', 'categories', 'units', 'isPemilik'));
    }

    private function validationMessages(): array
    {
        return [
            'code.required'          => 'Kode barang wajib diisi.',
            'code.unique'            => 'Kode barang sudah digunakan oleh barang lain.',
            'code.max'               => 'Kode barang maksimal 30 karakter.',
            'name.required'          => 'Nama barang wajib diisi.',
            'name.max'               => 'Nama barang maksimal 150 karakter.',
            'category_name.required' => 'Kategori barang wajib diisi.',
            'unit_id.required'       => 'Satuan barang wajib dipilih.',
            'unit_id.exists'         => 'Satuan yang dipilih tidak valid.',
            'selling_price.required' => 'Harga jual wajib diisi.',
            'selling_price.numeric'  => 'Harga jual harus berupa angka.',
            'selling_price.min'      => 'Harga jual tidak boleh kurang dari 0.',
            'cost_price.numeric'     => 'Harga modal harus berupa angka.',
            'cost_price.min'        => 'Harga modal tidak boleh kurang dari 0.',
            'min_stock.required'     => 'Batas stok minimum wajib diisi.',
            'min_stock.integer'      => 'Batas stok minimum harus berupa angka bulat.',
            'min_stock.min'          => 'Batas stok minimum tidak boleh kurang dari 0.',
            'is_active.required'     => 'Status barang wajib dipilih.',
            'is_active.boolean'      => 'Status barang tidak valid.',
        ];
    }

    public function store(Request $request)
    {
        if (!$request->user()->isPemilik()) {
            abort(403);
        }

        $validated = $request->validate([
            'code'          => ['required', 'string', 'max:30', Rule::unique('products', 'code')->whereNull('deleted_at')],
            'name'          => ['required', 'string', 'max:150'],
            'category_name' => ['required', 'string', 'max:80'],
            'unit_id'       => ['required', 'exists:units,id'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price'    => ['nullable', 'numeric', 'min:0'],
            'min_stock'     => ['required', 'integer', 'min:0'],
            'expiry_date'   => ['nullable', 'date'],
            'is_active'     => ['required', 'boolean'],
        ], $this->validationMessages());

        $category = Category::firstOrCreate(['name' => trim($validated['category_name'])]);

        Product::create([
            'code'          => strtoupper(trim($validated['code'])),
            'name'          => trim($validated['name']),
            'category_id'   => $category->id,
            'unit_id'       => $validated['unit_id'],
            'selling_price' => $validated['selling_price'],
            'cost_price'    => $validated['cost_price'],
            'stock'         => 0, // Stok awal selalu 0, berubah lewat Barang Masuk
            'min_stock'     => $validated['min_stock'],
            'expiry_date'   => $validated['expiry_date'] ?? null,
            'is_active'     => $validated['is_active'],
        ]);

        return redirect()->route('barang')->with('success', 'Barang baru berhasil ditambahkan!');
    }

    public function update(Request $request, Product $product)
    {
        if (!$request->user()->isPemilik()) {
            abort(403);
        }

        $validated = $request->validate([
            'code'          => ['required', 'string', 'max:30', Rule::unique('products', 'code')->ignore($product->id)->whereNull('deleted_at')],
            'name'          => ['required', 'string', 'max:150'],
            'category_name' => ['required', 'string', 'max:80'],
            'unit_id'       => ['required', 'exists:units,id'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price'    => ['nullable', 'numeric', 'min:0'],
            'min_stock'     => ['required', 'integer', 'min:0'],
            'expiry_date'   => ['nullable', 'date'],
            'is_active'     => ['required', 'boolean'],
        ], $this->validationMessages());

        $category = Category::firstOrCreate(['name' => trim($validated['category_name'])]);

        $product->update([
            'code'          => strtoupper(trim($validated['code'])),
            'name'          => trim($validated['name']),
            'category_id'   => $category->id,
            'unit_id'       => $validated['unit_id'],
            'selling_price' => $validated['selling_price'],
            'cost_price'    => $validated['cost_price'],
            'min_stock'     => $validated['min_stock'],
            'expiry_date'   => $validated['expiry_date'] ?? null,
            'is_active'     => $validated['is_active'],
        ]);

        return redirect()->route('barang')->with('success', 'Data barang berhasil diperbarui!');
    }

    public function destroy(Request $request, Product $product)
    {
        if (!$request->user()->isPemilik()) {
            abort(403);
        }

        $product->delete(); // Soft delete

        return redirect()->route('barang')->with('success', 'Barang berhasil dihapus.');
    }

    public function stockHistory(Request $request, Product $product)
    {
        if (!$request->user()->isPemilik()) {
            abort(403);
        }

        $movements = $product->stockMovements()
            ->with('creator:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($m) {
                $jenisLabel = match ($m->type) {
                    'barang_masuk' => 'Barang Masuk',
                    'penjualan'    => 'Penjualan',
                    'pembatalan'   => 'Pembatalan',
                    'koreksi'      => 'Koreksi',
                    default        => $m->type,
                };

                $qtyLabel = ($m->quantity > 0 ? '+' : '') . $m->quantity;

                return [
                    'waktu'           => $m->created_at->format('d/m/Y H.i'),
                    'time_only'       => $m->created_at->format('H.i'),
                    'jenis'           => $jenisLabel,
                    'type'            => $jenisLabel,
                    'type_raw'        => $m->type,
                    'jumlah'          => $qtyLabel,
                    'quantity_change' => $qtyLabel,
                    'stock_before'    => $m->stock_before,
                    'stock_after'     => $m->stock_after,
                    'pelaku'          => $m->creator->name ?? '-',
                ];
            });

        return response()->json([
            'product_name' => $product->name,
            'movements'    => $movements,
        ]);
    }
}