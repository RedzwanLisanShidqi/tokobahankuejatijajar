<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ChatbotService
{
    public function handleMessage(User $user, string $rawMessage): array
    {
        $cleanMessage = trim($rawMessage);

        $userMsg = ChatMessage::create([
            'user_id'    => $user->id,
            'sender'     => 'user',
            'message'    => $cleanMessage,
            'created_at' => now(),
        ]);

        $replyText = $this->generateReply($user, $cleanMessage);

        $botMsg = ChatMessage::create([
            'user_id'    => $user->id,
            'sender'     => 'bot',
            'message'    => $replyText,
            'created_at' => now(),
        ]);

        return [
            'user_message' => [
                'id'         => $userMsg->id,
                'sender'     => 'user',
                'message'    => $userMsg->message,
                'created_at' => Carbon::parse($userMsg->created_at)->format('H.i'),
            ],
            'bot_message' => [
                'id'         => $botMsg->id,
                'sender'     => 'bot',
                'message'    => $botMsg->message,
                'created_at' => Carbon::parse($botMsg->created_at)->format('H.i'),
            ],
        ];
    }

    protected function generateReply(User $user, string $message): string
    {
        $text = Str::lower($message);

        // 1. Pembatasan akses harga modal & keuntungan untuk Pegawai
        if (Str::contains($text, ['harga modal', 'modal'])) {
            if ($user->role !== 'pemilik') {
                return 'Maaf, informasi harga modal hanya dapat diakses oleh Pemilik toko.';
            }
            return 'Untuk melihat atau melengkapi harga modal per barang, silakan buka menu Data Barang atau Barang Masuk.';
        }

        if (Str::contains($text, ['keuntungan', 'untung', 'laba', 'profit'])) {
            if ($user->role !== 'pemilik') {
                return 'Maaf, informasi keuntungan toko khusus untuk Pemilik.';
            }
            return $this->answerProfit($text);
        }

        // 2. Daftar barang hampir habis / habis
        if (Str::contains($text, ['hampir habis', 'menipis', 'stok habis', 'barang habis', 'stok kosong'])) {
            return $this->answerLowOrEmptyStock();
        }

        // 3. Metode pembayaran terbanyak
        if (Str::contains($text, ['metode', 'pembayaran terbanyak', 'pembayaran paling', 'sering dipakai'])) {
            return $this->answerTopPaymentMethod($text);
        }

        // 4. Penjualan / pemasukan / transaksi hari ini atau kemarin
        if (Str::contains($text, ['penjualan', 'pemasukan', 'omzet', 'transaksi'])) {
            return $this->answerSales($text);
        }

        // 5. Harga jual barang tertentu
        if (Str::contains($text, ['harga'])) {
            return $this->answerProductPrice($text);
        }

        // 6. Stok barang tertentu
        if (Str::contains($text, ['stok', 'sisa', 'tersedia'])) {
            return $this->answerProductStock($text);
        }

        return "Maaf, saya belum memahami pertanyaan tersebut. Berikut contoh pertanyaan yang bisa saya jawab:\n"
            . "• \"Stok tepung terigu?\"\n"
            . "• \"Daftar barang hampir habis\"\n"
            . "• \"Harga gula pasir\"\n"
            . "• \"Total penjualan hari ini\" atau \"Penjualan kemarin\"\n"
            . "• \"Metode pembayaran terbanyak\""
            . ($user->role === 'pemilik' ? "\n• \"Keuntungan hari ini\"" : '');
    }

    protected function answerProductStock(string $text): string
    {
        $keyword = $this->extractProductKeyword($text, ['cek', 'berapa', 'stok', 'sisa', 'tersedia', 'barang', 'yang', 'ada', '?', '!']);
        if (mb_strlen($keyword) < 2) {
            return 'Sebutkan nama atau kode barang yang ingin dicek stoknya, misalnya: "Stok tepung terigu?"';
        }

        $products = Product::with('unit:id,name')
            ->where('is_active', true)
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'ilike', "%{$keyword}%")
                  ->orWhere('code', 'ilike', "%{$keyword}%");
            })
            ->limit(5)
            ->get(['id', 'code', 'name', 'unit_id', 'stock', 'min_stock']);

        if ($products->isEmpty()) {
            return "Barang dengan kata kunci \"{$keyword}\" tidak ditemukan.";
        }

        $lines = $products->map(function ($p) {
            $unit = $p->unit->name ?? '';
            $status = $p->stock <= 0 ? ' (Habis)' : ($p->stock <= $p->min_stock ? ' (Hampir Habis)' : '');
            return "• {$p->name}: {$p->stock} {$unit}{$status}";
        });

        return "Informasi stok saat ini:\n" . $lines->implode("\n");
    }

    protected function answerProductPrice(string $text): string
    {
        $keyword = $this->extractProductKeyword($text, ['cek', 'berapa', 'harga', 'jual', 'satuan', 'barang', '?', '!']);
        if (mb_strlen($keyword) < 2) {
            return 'Sebutkan nama atau kode barang yang ingin dicek harganya, misalnya: "Harga gula pasir?"';
        }

        $products = Product::with('unit:id,name')
            ->where('is_active', true)
            ->where(function ($q) use ($keyword) {
                $q->where('name', 'ilike', "%{$keyword}%")
                  ->orWhere('code', 'ilike', "%{$keyword}%");
            })
            ->limit(5)
            ->get(['id', 'code', 'name', 'unit_id', 'selling_price']);

        if ($products->isEmpty()) {
            return "Barang dengan kata kunci \"{$keyword}\" tidak ditemukan.";
        }

        $lines = $products->map(function ($p) {
            $unit = strtolower($p->unit->name ?? 'satuan');
            $price = 'Rp ' . number_format((int) round((float) $p->selling_price), 0, ',', '.');
            return "• {$p->name}: {$price} / {$unit}";
        });

        return "Harga jual barang:\n" . $lines->implode("\n");
    }

    protected function answerLowOrEmptyStock(): string
    {
        $products = Product::with('unit:id,name')
            ->where('is_active', true)
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(10)
            ->get(['id', 'name', 'unit_id', 'stock']);

        if ($products->isEmpty()) {
            return 'Semua stok barang aktif saat ini dalam kondisi aman (tidak ada yang habis atau hampir habis).';
        }

        $lines = $products->map(function ($p) {
            $unit = $p->unit->name ?? '';
            $label = $p->stock <= 0 ? 'HABIS' : "sisa {$p->stock} {$unit}";
            return "• {$p->name} ({$label})";
        });

        return "Daftar barang habis / hampir habis:\n" . $lines->implode("\n");
    }

    protected function answerSales(string $text): string
    {
        $isYesterday = Str::contains($text, 'kemarin');
        $date = $isYesterday ? now()->subDay()->toDateString() : now()->toDateString();
        $label = $isYesterday ? 'kemarin' : 'hari ini';

        $stats = Transaction::whereDate('transacted_at', $date)
            ->where('status', 'selesai')
            ->selectRaw('COUNT(*) as trx_count, COALESCE(SUM(total), 0) as total_sales')
            ->first();

        $count = (int) ($stats->trx_count ?? 0);
        $total = 'Rp ' . number_format((int) round((float) ($stats->total_sales ?? 0)), 0, ',', '.');

        return "Penjualan {$label}: {$count} transaksi selesai dengan total {$total}.";
    }

    protected function answerProfit(string $text): string
    {
        $isYesterday = Str::contains($text, 'kemarin');
        $date = $isYesterday ? now()->subDay()->toDateString() : now()->toDateString();
        $label = $isYesterday ? 'kemarin' : 'hari ini';

        $profit = DB::table('v_transaction_profit')
            ->whereDate('transacted_at', $date)
            ->where('items_missing_cost', 0)
            ->sum('gross_profit');

        $missingCount = DB::table('v_transaction_profit')
            ->whereDate('transacted_at', $date)
            ->where('items_missing_cost', '>', 0)
            ->count();

        $formatted = 'Rp ' . number_format((int) round((float) $profit), 0, ',', '.');
        $note = $missingCount > 0
            ? " (Catatan: {$missingCount} transaksi belum bermodal lengkap sehingga belum dihitung)."
            : '';

        return "Keuntungan kotor {$label}: {$formatted}.{$note}";
    }

    protected function answerTopPaymentMethod(string $text): string
    {
        $isYesterday = Str::contains($text, 'kemarin');
        $date = $isYesterday ? now()->subDay()->toDateString() : now()->toDateString();
        $label = $isYesterday ? 'kemarin' : 'hari ini';

        $top = Transaction::whereDate('transacted_at', $date)
            ->where('status', 'selesai')
            ->select('payment_method', DB::raw('COUNT(*) as total_trx'), DB::raw('SUM(total) as total_amount'))
            ->groupBy('payment_method')
            ->orderByDesc('total_trx')
            ->first();

        if (!$top) {
            return "Belum ada transaksi selesai {$label}.";
        }

        $method = strtoupper($top->payment_method);
        $amount = 'Rp ' . number_format((int) round((float) $top->total_amount), 0, ',', '.');

        return "Metode pembayaran terbanyak {$label} adalah {$method} ({$top->total_trx} transaksi, total {$amount}).";
    }

    protected function extractProductKeyword(string $text, array $stopWords): string
    {
        $cleaned = str_replace($stopWords, ' ', $text);
        return trim(preg_replace('/\s+/', ' ', $cleaned));
    }
}
