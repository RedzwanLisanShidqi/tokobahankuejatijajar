<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Mencatat barang masuk, menambah stok produk, dan mencatat pergerakan stok.
     */
    public function recordStockIn(array $data, int $userId, bool $isPemilik): StockIn
    {
        return DB::transaction(function () use ($data, $userId, $isPemilik) {
            // Kunci baris produk untuk mencegah race condition
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);

            // Cari atau buat supplier baru jika diketik manual
            $supplier = Supplier::firstOrCreate([
                'name' => trim($data['supplier_name'])
            ]);

            $costPrice = ($isPemilik && isset($data['cost_price']) && $data['cost_price'] !== '')
                ? $data['cost_price']
                : null;

            $stockIn = StockIn::create([
                'product_id'  => $product->id,
                'supplier_id' => $supplier->id,
                'quantity'    => $data['quantity'],
                'cost_price'  => $costPrice,
                'received_at' => now(),
                'created_by'  => $userId,
            ]);

            $stockBefore = $product->stock;
            $stockAfter  = $stockBefore + $data['quantity'];

            // Update stok produk (dan harga modal jika diisi oleh pemilik)
            $updateData = ['stock' => $stockAfter];
            if ($costPrice !== null) {
                $updateData['cost_price'] = $costPrice;
            }
            $product->update($updateData);

            // Catat pergerakan stok
            StockMovement::create([
                'product_id'     => $product->id,
                'type'           => 'barang_masuk',
                'quantity'       => $data['quantity'],
                'stock_before'   => $stockBefore,
                'stock_after'    => $stockAfter,
                'reference_type' => 'stock_in',
                'reference_id'   => $stockIn->id,
                'created_by'     => $userId,
                'created_at'     => now(),
            ]);

            return $stockIn;
        });
    }

    /**
     * Pemilik melengkapi harga modal pada catatan barang masuk yang kosong,
     * memperbarui harga modal produk jika catatan terbaru, serta backfill transaksi lama.
     */
    public function completeCostPrice(StockIn $stockIn, float $costPrice): void
    {
        DB::transaction(function () use ($stockIn, $costPrice) {
            $stockIn->update(['cost_price' => $costPrice]);

            // Cek apakah ini catatan barang masuk terbaru untuk produk terkait
            $latestStockIn = StockIn::where('product_id', $stockIn->product_id)
                ->latest('received_at')
                ->latest('id')
                ->first();

            if ($latestStockIn && $latestStockIn->id === $stockIn->id) {
                Product::where('id', $stockIn->product_id)->update([
                    'cost_price' => $costPrice
                ]);
            }

            // Backfill transaction_items yang cost_price-nya masih NULL untuk produk ini
            TransactionItem::where('product_id', $stockIn->product_id)
                ->whereNull('cost_price')
                ->update(['cost_price' => $costPrice]);
        });
    }
}