<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * Memproses transaksi penjualan secara atomik.
     */
    public function process(array $payload, int $userId): Transaction
    {
        $cartItems = $payload['items'] ?? [];
        if (empty($cartItems)) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang Masih Kosong!',
            ]);
        }

        $paymentMethod = $payload['payment_method'];

        return DB::transaction(function () use ($cartItems, $paymentMethod, $payload, $userId) {
            // Gabungkan kuantitas jika ada product_id duplikat dari klien
            $groupedQty = [];
            foreach ($cartItems as $item) {
                $pid = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                if ($qty <= 0) {
                    throw ValidationException::withMessages([
                        'cart' => 'Jumlah barang harus minimal 1.',
                    ]);
                }
                $groupedQty[$pid] = ($groupedQty[$pid] ?? 0) + $qty;
            }

            // Kunci baris produk secara berurutan (by id) untuk mencegah deadlock & stok negatif
            ksort($groupedQty);
            $productIds = array_keys($groupedQty);

            $products = Product::with('unit')
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $preparedItems = [];

            foreach ($groupedQty as $productId => $qty) {
                /** @var Product|null $product */
                $product = $products->get($productId);

                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu barang tidak tersedia atau sudah nonaktif.',
                    ]);
                }

                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak cukup (sisa {$product->stock})",
                    ]);
                }

                // Ambil harga jual & harga modal murni dari database
                $sellingPrice = (int) round((float) $product->selling_price);
                $subtotal     = $sellingPrice * $qty;
                $total       += $subtotal;

                $preparedItems[] = [
                    'product'       => $product,
                    'quantity'      => $qty,
                    'selling_price' => $sellingPrice,
                    'cost_price'    => $product->cost_price,
                    'subtotal'      => $subtotal,
                ];
            }

            // Validasi pembayaran
            $amountReceived = null;
            $changeAmount   = null;

            if ($paymentMethod === 'tunai') {
                $amountReceived = isset($payload['amount_received']) && $payload['amount_received'] !== ''
                    ? (int) round((float) $payload['amount_received'])
                    : 0;

                if ($amountReceived < $total) {
                    throw ValidationException::withMessages([
                        'amount_received' => 'Uang Tunai Kurang!',
                    ]);
                }

                $changeAmount = $amountReceived - $total;
            } else {
                if (empty($payload['payment_confirmed'])) {
                    throw ValidationException::withMessages([
                        'payment_confirmed' => 'Konfirmasi Pembayaran Terlebih Dahulu!',
                    ]);
                }
            }

            $now = now();

            // Simpan header transaksi (transaction_number diisi otomatis oleh sequence DB)
            $transaction = Transaction::create([
                'user_id'         => $userId,
                'payment_method'  => $paymentMethod,
                'total'           => $total,
                'amount_received' => $amountReceived,
                'change_amount'   => $changeAmount,
                'status'          => 'selesai',
                'transacted_at'   => $now,
            ]);

            // Refresh untuk membaca transaction_number (TRX-001, dst.) yang dihasilkan DB
            $transaction->refresh();

            foreach ($preparedItems as $row) {
                /** @var Product $product */
                $product     = $row['product'];
                $qty         = $row['quantity'];
                $stockBefore = $product->stock;
                $stockAfter  = $stockBefore - $qty;

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $product->id,
                    'product_name'   => $product->name,
                    'unit_name'      => $product->unit->name ?? null,
                    'quantity'       => $qty,
                    'selling_price'  => $row['selling_price'],
                    'cost_price'     => $row['cost_price'],
                    'subtotal'       => $row['subtotal'],
                ]);

                $product->update(['stock' => $stockAfter]);

                StockMovement::create([
                    'product_id'     => $product->id,
                    'type'           => 'penjualan',
                    'quantity'       => -$qty,
                    'stock_before'   => $stockBefore,
                    'stock_after'    => $stockAfter,
                    'reference_type' => 'transaction',
                    'reference_id'   => $transaction->id,
                    'created_by'     => $userId,
                    'created_at'     => $now,
                ]);
            }

            return $transaction->load(['user:id,name', 'items:id,transaction_id,product_name,unit_name,quantity,selling_price,subtotal']);
        });
    }
}