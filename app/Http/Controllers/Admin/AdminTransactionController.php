<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Order;
use Illuminate\Http\Request;

class AdminTransactionController extends Controller
{
    public function index(Request $request)
    {
        // Otomatis bersihkan tagihan pending yang sudah lewat 15 menit
        \Illuminate\Support\Facades\Artisan::call('invoices:delete-expired-pending');

        $search = $request->query('search');
        $status = $request->query('status');
        $reviewStatus = $request->query('review_status');

        // Data ulasan pelanggan untuk cek status review transaksi
        $reviewedList = \App\Models\CustomerReview::whereNotNull('order_id')
            ->get(['id', 'order_id', 'rating', 'review_text', 'customer_name']);
        $reviewedOrderIds = $reviewedList->pluck('order_id')->filter()->unique()->toArray();
        $reviewedMap = $reviewedList->keyBy('order_id');

        // Top Up Game Query (Hanya game biasa, pisahkan dari aplikasi premium dan transfer saldo)
        $gameQuery = Transaction::with(['game', 'gameProduct', 'user'])
            ->where(function ($q) {
                $q->whereDoesntHave('game', function ($gq) {
                    $gq->whereIn('category', ['Aplikasi Premium', 'App & Entertainment', 'streaming'])
                       ->orWhere('category', 'LIKE', '%transfer%');
                })->where('id', 'not like', 'INV/APKPRE/%')
                  ->where('id', 'not like', 'INV/TRASA/%')
                  ->where('id', 'not like', 'INV/CART/%');
            })
            ->latest();

        // Aplikasi Premium Query
        $appQuery = Transaction::with(['game', 'gameProduct', 'user'])
            ->where(function ($q) {
                $q->whereHas('game', function ($gq) {
                    $gq->whereIn('category', ['Aplikasi Premium', 'App & Entertainment', 'streaming']);
                })->orWhere('id', 'like', 'INV/APKPRE/%');
            })
            ->where('id', 'not like', 'INV/CART/%')
            ->latest();

        // Transfer Saldo Query
        $transferQuery = Transaction::with(['game', 'gameProduct', 'user'])
            ->where(function ($q) {
                $q->whereHas('game', function ($gq) {
                    $gq->where('category', 'LIKE', '%transfer%');
                })->orWhere('id', 'like', 'INV/TRASA/%');
            })
            ->latest();

        // Keranjang Query (pembayaran gabungan beberapa produk, tab tersendiri)
        // Tabel rincian barang mungkin belum ada di sebagian lingkungan,
        // jadi query hanya dijalankan bila tabelnya tersedia.
        $cartTableReady = \Illuminate\Support\Facades\Schema::hasTable('transaction_items');
        $cartQuery = $cartTableReady
            ? Transaction::with(['user', 'items'])
                ->where('id', 'like', 'INV/CART/%')
                ->latest()
            : null;

        if ($search) {
            $filterClosure = function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhere('target_field_1', 'like', "%{$search}%")
                  ->orWhere('target_field_2', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('phone_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('game', function ($gq) use ($search) {
                      $gq->where('name', 'like', "%{$search}%");
                  });
            };
            $gameQuery->where($filterClosure);
            $appQuery->where($filterClosure);
            $transferQuery->where($filterClosure);
            if ($cartQuery) {
                $cartQuery->where($filterClosure);
            }
        }

        if ($status) {
            $gameQuery->where('status', $status);
            $appQuery->where('status', $status);
            $transferQuery->where('status', $status);
            if ($cartQuery) {
                $cartQuery->where('status', $status);
            }
        }

        // Filter berdasarkan status review pelanggan
        if ($reviewStatus === 'reviewed') {
            $strippedIds = array_map(function($id) {
                return str_starts_with($id, 'TRX-') ? substr($id, 4) : $id;
            }, $reviewedOrderIds);
            $allKeys = array_unique(array_merge($reviewedOrderIds, $strippedIds));

            $gameQuery->where(function ($q) use ($allKeys) {
                $q->whereIn('invoice_number', $allKeys)
                  ->orWhereIn('id', $allKeys);
            });
            $appQuery->where(function ($q) use ($allKeys) {
                $q->whereIn('invoice_number', $allKeys)
                  ->orWhereIn('id', $allKeys);
            });
            $transferQuery->where(function ($q) use ($allKeys) {
                $q->whereIn('invoice_number', $allKeys)
                  ->orWhereIn('id', $allKeys);
            });
            if ($cartQuery) {
                $cartQuery->where(function ($q) use ($allKeys) {
                    $q->whereIn('invoice_number', $allKeys)
                      ->orWhereIn('id', $allKeys);
                });
            }
        } elseif ($reviewStatus === 'unreviewed') {
            $strippedIds = array_map(function($id) {
                return str_starts_with($id, 'TRX-') ? substr($id, 4) : $id;
            }, $reviewedOrderIds);
            $allKeys = array_unique(array_merge($reviewedOrderIds, $strippedIds));

            $gameQuery->where(function ($q) use ($allKeys) {
                $q->whereNotIn('invoice_number', $allKeys)
                  ->whereNotIn('id', $allKeys);
            })->whereIn('status', ['success', 'paid']);

            $appQuery->where(function ($q) use ($allKeys) {
                $q->whereNotIn('invoice_number', $allKeys)
                  ->whereNotIn('id', $allKeys);
            })->whereIn('status', ['success', 'paid']);
            $transferQuery->where(function ($q) use ($allKeys) {
                $q->whereNotIn('invoice_number', $allKeys)
                  ->whereNotIn('id', $allKeys);
            })->whereIn('status', ['success', 'paid']);
            if ($cartQuery) {
                $cartQuery->where(function ($q) use ($allKeys) {
                    $q->whereNotIn('invoice_number', $allKeys)
                      ->whereNotIn('id', $allKeys);
                })->whereIn('status', ['success', 'paid']);
            }
        }

        $transactions = $gameQuery->paginate(20, ['*'], 'topup_page')->withQueryString();
        $appTransactions = $appQuery->paginate(20, ['*'], 'app_page')->withQueryString();
        $transferTransactions = $transferQuery->paginate(20, ['*'], 'transfer_page')->withQueryString();
        $cartTransactions = $cartQuery
            ? $cartQuery->paginate(20, ['*'], 'cart_page')->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20, 1, ['pageName' => 'cart_page']);

        // Software / License Orders
        $orders = Order::with(['product', 'plan', 'user'])->latest()->paginate(20);

        // CV Builder Orders
        $cvOrdersQuery = \Illuminate\Support\Facades\DB::table('cvs')
            ->join('cv_templates', 'cvs.template_id', '=', 'cv_templates.id')
            ->select('cvs.*', 'cv_templates.name as template_name', 'cv_templates.price', 'cv_templates.slug as template_slug')
            ->latest('cvs.created_at');

        if ($search) {
            $cvOrdersQuery->where(function($q) use ($search) {
                $q->where('cvs.invoice_number', 'like', "%{$search}%")
                  ->orWhere('cvs.name', 'like', "%{$search}%")
                  ->orWhere('cvs.email', 'like', "%{$search}%")
                  ->orWhere('cvs.phone', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $cvOrdersQuery->where('cvs.status', strtoupper($status));
        }

        $cvOrders = $cvOrdersQuery->paginate(20, ['*'], 'cv_page')->withQueryString();

        // User Wallet Deposits
        $depositsQuery = \App\Models\Deposit::with('user')->latest();
        if ($search) {
            $depositsQuery->where(function($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                  ->orWhereHas('user', function($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }
        if ($status) {
            $depositsQuery->where('status', $status);
        }
        $deposits = $depositsQuery->paginate(20, ['*'], 'dep_page')->withQueryString();

        // Otomatis sinkronkan transaksi game & aplikasi yang provider_sn nya masih pending / placeholder
        try {
            $vipService = app(\App\Services\VipResellerService::class);
            foreach ($appTransactions as $t) {
                $prod = $t->gameProduct ?? $t->product;
                if ($prod && ($prod->provider === 'manual' || ($t->game && $t->game->category === 'manual'))) {
                    if (in_array(strtolower($t->status), ['processing', 'paid', 'success']) && (empty($t->provider_sn) || \App\Services\VipResellerService::isPendingSn($t->provider_sn))) {
                        \App\Models\GameProductStock::fulfillManualStock($t);
                    }
                    continue;
                }
                if (\App\Services\VipResellerService::isPendingSn($t->provider_sn)) {
                    $vipService->syncTransaction($t);
                }
            }
            foreach ($transactions as $t) {
                $prod = $t->gameProduct ?? $t->product;
                if ($prod && ($prod->provider === 'manual' || ($t->game && $t->game->category === 'manual'))) {
                    if (in_array(strtolower($t->status), ['processing', 'paid', 'success']) && (empty($t->provider_sn) || \App\Services\VipResellerService::isPendingSn($t->provider_sn))) {
                        \App\Models\GameProductStock::fulfillManualStock($t);
                    }
                    continue;
                }
                if (\App\Services\VipResellerService::isPendingSn($t->provider_sn)) {
                    $vipService->syncTransaction($t);
                }
            }
        } catch (\Throwable $e) {}

        return view('admin.transactions.index', compact('transactions', 'appTransactions', 'transferTransactions', 'cartTransactions', 'orders', 'cvOrders', 'deposits', 'search', 'status', 'reviewedMap', 'reviewStatus'));
    }

    public function invoice(string $id)
    {
        $transaction = Transaction::with(['game', 'gameProduct', 'user'])
            ->where(function ($q) use ($id) {
                $q->where('id', $id)->orWhere('invoice_number', $id);
            })
            ->first();

        if ($transaction) {
            $prod = $transaction->gameProduct ?? $transaction->product;
            if ($prod && ($prod->provider === 'manual' || ($transaction->game && $transaction->game->category === 'manual'))) {
                if (in_array(strtolower($transaction->status), ['processing', 'paid', 'success']) && (empty($transaction->provider_sn) || \App\Services\VipResellerService::isPendingSn($transaction->provider_sn))) {
                    \App\Models\GameProductStock::fulfillManualStock($transaction);
                    $transaction->refresh();
                }
            } else {
                if (\App\Services\VipResellerService::isPendingSn($transaction->provider_sn) || $transaction->status === 'processing') {
                    try {
                        $vipService = app(\App\Services\VipResellerService::class);
                        $vipService->syncTransaction($transaction);
                    } catch (\Throwable $e) {}
                }
            }

            return view('transactions.invoice', [
                'type' => 'topup',
                'data' => $transaction,
                'isAdmin' => true,
            ]);
        }

        $order = Order::with(['product', 'plan', 'user'])->where('order_number', $id)->first();
        if ($order) {
            return view('transactions.invoice', [
                'type' => 'order',
                'data' => $order,
                'isAdmin' => true,
            ]);
        }

        $cv = \Illuminate\Support\Facades\DB::table('cvs')
            ->join('cv_templates', 'cvs.template_id', '=', 'cv_templates.id')
            ->where('cvs.invoice_number', $id)
            ->orWhere('cvs.access_token', $id)
            ->orWhere('cvs.id', $id)
            ->select('cvs.*', 'cv_templates.name as template_name', 'cv_templates.price', 'cv_templates.slug as template_slug')
            ->first();

        if ($cv) {
            return view('checkout.cv', compact('cv'));
        }

        abort(404, 'Invoice tidak ditemukan.');
    }

    public function approveCv($id)
    {
        $cv = \Illuminate\Support\Facades\DB::table('cvs')
            ->where('id', $id)
            ->orWhere('access_token', $id)
            ->first();

        if (!$cv) {
            return redirect()->route('admin.transactions.index')->with('error', 'Data CV tidak ditemukan.');
        }

        \Illuminate\Support\Facades\DB::table('cvs')->where('id', $cv->id)->update([
            'status' => 'PAID',
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.transactions.index')->with('success', "Pembayaran CV untuk {$cv->name} (#{$cv->invoice_number}) BERHASIL DI-ACC! Link download PDF kini aktif untuk pengguna.");
    }

    public function rejectCv($id)
    {
        $cv = \Illuminate\Support\Facades\DB::table('cvs')
            ->where('id', $id)
            ->orWhere('access_token', $id)
            ->first();

        if (!$cv) {
            return redirect()->route('admin.transactions.index')->with('error', 'Data CV tidak ditemukan.');
        }

        \Illuminate\Support\Facades\DB::table('cvs')->where('id', $cv->id)->update([
            'status' => 'FAILED',
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.transactions.index')->with('error', "Pesanan CV (#{$cv->invoice_number}) telah ditolak/dibatalkan.");
    }

    public function approveOrder($id)
    {
        $order = Order::with(['product', 'plan', 'user'])->where('id', $id)->orWhere('order_number', $id)->first();

        if (!$order) {
            return redirect()->route('admin.transactions.index')->with('error', 'Data pesanan software tidak ditemukan.');
        }

        $order->update([
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'updated_at' => now(),
        ]);

        // Aktifkan Subscription untuk pengguna
        if ($order->user_id && $order->product_id) {
            $duration = $order->plan->duration_days ?? 365;
            \App\Models\Subscription::updateOrCreate(
                [
                    'user_id' => $order->user_id,
                    'product_id' => $order->product_id,
                ],
                [
                    'plan_id' => $order->plan_id,
                    'order_id' => $order->id,
                    'status' => 'ACTIVE',
                    'start_date' => now(),
                    'end_date' => now()->addDays($duration),
                ]
            );
        }

        return redirect()->route('admin.transactions.index')->with('success', "Pesanan Software #{$order->order_number} BERHASIL DI-ACC! Lisensi pelanggan kini aktif.");
    }

    public function rejectOrder($id)
    {
        $order = Order::where('id', $id)->orWhere('order_number', $id)->first();

        if (!$order) {
            return redirect()->route('admin.transactions.index')->with('error', 'Data pesanan software tidak ditemukan.');
        }

        $order->update([
            'payment_status' => 'FAILED',
            'order_status' => 'CANCELLED',
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.transactions.index')->with('error', "Pesanan Software #{$order->order_number} telah ditolak/dibatalkan.");
    }

    public function destroyOrder($id)
    {
        try {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            $order = Order::where('id', $id)->orWhere('order_number', $id)->first();
            if ($order) {
                \App\Models\Subscription::where('order_id', $order->id)->delete();
                $order->delete();
            } else {
                \Illuminate\Support\Facades\DB::table('orders')->where('id', $id)->orWhere('order_number', $id)->delete();
            }
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            return back()->with('success', "Data pesanan software berhasil dihapus.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            return back()->with('error', "Gagal menghapus data order: " . $e->getMessage());
        }
    }

    public function approve($id)
    {
        $transaction = Transaction::with(['game', 'gameProduct', 'user'])->findOrFail($id);

        if ($transaction->isCart()) {
            return $this->approveCart($transaction);
        }

        if ($transaction->status === 'success' && !empty($transaction->provider_sn)) {
            return back()->with('info', 'Transaksi ini sudah berstatus Sukses sebelumnya.');
        }

        $product = $transaction->gameProduct ?? $transaction->product;
        $game = $transaction->game;

        // JIKA PRODUK MANUAL (CLAUDE AI / CHATGPT MANUAL):
        if ($product && ($product->provider === 'manual' || ($game && $game->category === 'manual'))) {
            $hasStockPool = $product->stocks()->exists();
            if ($hasStockPool) {
                $transaction->update(['status' => 'processing']);
                $fulfilled = \App\Models\GameProductStock::fulfillManualStock($transaction);
                if ($fulfilled) {
                    return back()->with('success', "Pesanan {$product->name} #{$transaction->id} BERHASIL di-ACC! 1 Stok/Token telah otomatis diberikan ke customer.");
                } else {
                    $transaction->update(['status' => 'paid']);
                    return back()->with('warning', "Pembayaran di-ACC, namun stok instan sedang KOSONG. Silakan tambahkan stok di Kelola Stok.");
                }
            } else {
                // Untuk produk yang tidak menggunakan stok instan (misal ChatGPT: admin beli dulu ke supplier lalu input akun)
                $transaction->update(['status' => 'processing']);
                return back()->with('success', "Pesanan {$product->name} #{$transaction->id} berhasil di-ACC! Silakan proses akun dan klik tombol 'Input Token/SN' untuk memberikan akun ke pembeli.");
            }
        }

        $transaction->update(['status' => 'processing']);

        try {
            if ($product && $game) {
                $vipService = app(\App\Services\VipResellerService::class);
                if (method_exists($vipService, 'order')) {
                    $orderRes = $vipService->order(
                        $product->product_code,
                        $transaction->target_field_1,
                        $transaction->target_field_2,
                        $transaction->id
                    );
                } else {
                    $orderRes = $vipService->createOrder(
                        $product->product_code,
                        $transaction->target_field_1,
                        $transaction->target_field_2 ?? ''
                    );
                }

                if (isset($orderRes['result']) && $orderRes['result'] === true) {
                    $sn = $orderRes['data']['sn'] ?? ($orderRes['data']['note'] ?? null);
                    $transaction->update([
                        'status' => 'success',
                        'provider_trx_id' => $orderRes['data']['trxid'] ?? null,
                        'provider_sn' => $sn,
                    ]);

                    \App\Services\NotificationService::sendOrderSuccessNotification($transaction->fresh());
                    \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());

                    return back()->with('success', "Pesanan #{$transaction->id} BERHASIL di-ACC! " . ($sn ? "Detail Akun/SN: {$sn}" : "Proses sukses via API VIP Reseller."));
                } else {
                    $errMsg = $orderRes['message'] ?? 'API Provider gagal memproses pesanan.';
                    $transaction->update(['status' => 'paid']);
                    return back()->with('warning', "API VIP Reseller Menolak: \"{$errMsg}\". Dana Anda di VIP Reseller aman (tidak terpotong). Anda dapat klik tombol 'Refund Saldo' untuk mengembalikan dana ke customer, atau kirim manual lalu klik 'Manual'.");
                }
            }
        } catch (\Exception $e) {
            $transaction->update(['status' => 'paid']);
            return back()->with('warning', "Pembayaran Diterima, namun terjadi kendala koneksi API: {$e->getMessage()}. Silakan kirim manual jika perlu.");
        }

        $transaction->update(['status' => 'success']);
        \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());
        return back()->with('success', "Pesanan #{$transaction->id} berhasil disetujui.");
    }

    public function syncProviderStatus($id, \App\Services\VipResellerService $vipService)
    {
        $transaction = Transaction::where('id', $id)->orWhere('invoice_number', $id)->firstOrFail();

        if ($transaction->isCart()) {
            return $this->syncCart($transaction);
        }

        $prod = $transaction->gameProduct ?? $transaction->product;
        if ($prod && ($prod->provider === 'manual' || ($transaction->game && $transaction->game->category === 'manual'))) {
            $fulfilled = \App\Models\GameProductStock::fulfillManualStock($transaction);
            if ($fulfilled) {
                return back()->with('success', '1 Stok manual berhasil dialokasikan ke pesanan ini!');
            }
            return back()->with('warning', 'Stok manual sedang kosong atau belum diinput.');
        }
        
        $synced = $vipService->syncTransaction($transaction);
        if ($synced) {
            \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());
            $sn = $transaction->provider_sn;
            return back()->with('success', "Status berhasil disinkronkan dari VIP Reseller: Status [{$transaction->status}]" . ($sn ? " | Info/Link Akun: {$sn}" : ''));
        }

        return back()->with('warning', 'Data transaksi belum ditemukan atau status masih diproses oleh server VIP Reseller.');
    }

    /**
     * Kirim gambar bukti pengiriman (mis. bukti transfer) ke email customer.
     */
    public function sendProof(\Illuminate\Http\Request $request, $id)
    {
        $transaction = Transaction::where('id', $id)->orWhere('invoice_number', $id)->firstOrFail();

        $request->validate([
            'proof_image' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
            'note' => 'nullable|string|max:1000',
        ]);

        $email = $transaction->user->email ?? null;
        if (!$email) {
            return back()->with('error', 'Transaksi ini tidak memiliki email customer, bukti tidak dapat dikirim.');
        }

        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('transactions', 'proof_image')) {
                \Illuminate\Support\Facades\Schema::table('transactions', function ($table) {
                    $table->string('proof_image')->nullable();
                    $table->timestamp('proof_sent_at')->nullable();
                });
            }
        } catch (\Throwable $e) {}

        $uploadDir = public_path('images/proofs');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $file = $request->file('proof_image');
        $fileName = time() . '_proof_' . \Illuminate\Support\Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $fileName);
        $proofPath = 'images/proofs/' . $fileName;

        $transaction->update([
            'proof_image' => $proofPath,
            'proof_sent_at' => now(),
        ]);

        try {
            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\TransactionProofMail($transaction->fresh(), $proofPath, $request->input('note')));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gambar bukti tersimpan, tetapi email gagal dikirim: ' . $e->getMessage());
        }

        return back()->with('success', 'Bukti berhasil dikirim ke email customer (' . $email . ').');
    }

    public function updateSn(\Illuminate\Http\Request $request, $id, \App\Services\VipResellerService $vipService)
    {
        $transaction = Transaction::where('id', $id)->orWhere('invoice_number', $id)->firstOrFail();
        
        if ($request->has('sync_vip')) {
            $synced = $vipService->syncTransaction($transaction);
            if ($synced) {
                return back()->with('success', 'Data Akun & Status berhasil ditarik otomatis dari VIP Reseller!');
            }
            return back()->with('warning', 'Belum ada data terbaru dari VIP Reseller untuk transaksi ini.');
        }

        $sn = trim($request->input('provider_sn', ''));
        $newStatus = $sn ? 'success' : $transaction->status;
        $transaction->update([
            'provider_sn' => $sn ?: null,
            'status' => $newStatus,
        ]);

        if ($newStatus === 'success') {
            \App\Services\NotificationService::sendOrderSuccessNotification($transaction->fresh());
        }

        return back()->with('success', 'Informasi Akun / Serial Number berhasil disimpan dan langsung tampil di Invoice!');
    }

    /**
     * Input SN/akun untuk satu barang di dalam transaksi keranjang.
     * Barang itu ditandai sukses dan SN-nya tampil di invoice pembeli;
     * barang lain dalam keranjang yang sama tidak terpengaruh.
     */
    public function updateCartItemSn(\Illuminate\Http\Request $request, $itemId)
    {
        $request->validate([
            'sn' => 'required|string|max:1000',
        ]);

        $item = \App\Models\TransactionItem::findOrFail($itemId);
        $parent = $item->transaction;

        if (!$parent || !$parent->isCart()) {
            return back()->with('error', 'Barang ini bukan bagian dari transaksi keranjang.');
        }

        if (strtolower((string) $item->status) === 'refunded') {
            return back()->with('error', 'Barang ' . ($item->product_name ?: 'ini') . ' sudah di-refund ke Saldo Akun pembeli, SN tidak dapat diinput lagi.');
        }

        \App\Services\CartFulfillmentService::markItemSuccess($parent, $item, trim($request->input('sn')));

        return back()->with('success', 'SN untuk barang ' . ($item->product_name ?: 'keranjang') . ' berhasil disimpan, barang ditandai sukses dan SN tampil di invoice pembeli.');
    }

    public function refundToBalance($id)
    {
        $transaction = Transaction::with(['user', 'game', 'gameProduct'])->findOrFail($id);

        if ($transaction->isCart()) {
            return $this->refundCart($transaction);
        }

        if ($transaction->status === 'refunded') {
            return back()->with('info', "Transaksi #{$transaction->id} sudah berstatus Refund sebelumnya.");
        }

        if (!$transaction->user_id || !$transaction->user) {
            return back()->with('error', "Transaksi #{$transaction->id} tidak terhubung dengan akun user terdaftar, tidak dapat di-refund ke Saldo Akun.");
        }

        $user = $transaction->user;
        $amount = (float) $transaction->amount;

        // 1. Tambah Saldo User
        $user->increment('balance', $amount);

        // 2. Update status transaksi
        $transaction->update([
            'status' => 'refunded',
        ]);

        // 3. Kirim notifikasi WhatsApp via Fonnte jika nomor telepon user tersedia
        if (!empty($user->phone_number)) {
            try {
                $targetPhone = preg_replace('/[^0-9]/', '', $user->phone_number);
                if (str_starts_with($targetPhone, '0')) {
                    $targetPhone = '62' . substr($targetPhone, 1);
                }
                $token = \App\Models\Setting::get('fonnte_token') ?: (config('services.fonnte.token') ?: env('FONNTE_TOKEN'));
                $gameName = $transaction->game->name ?? 'Game';
                $waMsg = "Halo *{$user->name}*,\n\n"
                       . "Pesanan Top Up Anda *#{$transaction->id}* ({$gameName}) telah dibatalkan oleh Admin.\n\n"
                       . "💰 Dana sebesar *Rp" . number_format($amount, 0, ',', '.') . "* telah berhasil *DIKEMBALIKAN KE SALDO AKUN TOTAP STORE* Anda.\n\n"
                       . "Saldo Anda saat ini: *Rp" . number_format($user->balance, 0, ',', '.') . "*\n"
                       . "Anda dapat menggunakan saldo ini untuk memesan kembali dengan User ID yang benar tanpa perlu transfer uang lagi.\n\n"
                       . "Kunjungi: https://totapstore.com\nTerima kasih!";

                \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => $token,
                ])->post('https://api.fonnte.com/send', [
                    'target' => $targetPhone,
                    'message' => $waMsg,
                ]);
            } catch (\Throwable $e) {}
        }

        return back()->with('success', "Dana sebesar Rp" . number_format($amount, 0, ',', '.') . " BERHASIL DI-REFUND ke Saldo Akun {$user->name}! Status transaksi kini 'Refunded'.");
    }

    public function manualSuccess($id)
    {
        $transaction = Transaction::findOrFail($id);

        if ($transaction->isCart()) {
            return $this->manualSuccessCart($transaction);
        }

        $transaction->update([
            'status' => 'success',
            'provider_trx_id' => $transaction->provider_trx_id ?? 'MANUAL-ADMIN-' . time(),
        ]);

        \App\Services\NotificationService::sendOrderSuccessNotification($transaction->fresh());
        \App\Helpers\ResellerHelper::creditForTransaction($transaction->fresh());

        return back()->with('success', "Pesanan #{$transaction->id} berhasil ditandai sebagai SUKSES secara manual!");
    }

    public function reject($id)
    {
        $transaction = Transaction::findOrFail($id);

        if ($transaction->isCart()) {
            return $this->rejectCart($transaction);
        }

        $transaction->update([
            'status' => 'failed',
        ]);

        return back()->with('error', "Pesanan #{$transaction->id} telah dibatalkan / ditolak.");
    }

    /**
     * Ringkasan hasil pemenuhan keranjang untuk pesan admin.
     */
    private function cartSummaryMessage(Transaction $transaction, array $summary): string
    {
        $processing = (int) ($summary['processing'] ?? 0) + (int) ($summary['pending'] ?? 0);

        return "Pesanan keranjang #{$transaction->id}: "
            . (int) ($summary['success'] ?? 0) . ' barang terkirim, '
            . $processing . ' barang masih diproses, '
            . (int) ($summary['refunded'] ?? 0) . ' barang di-refund ke Saldo Akun pembeli.';
    }

    /**
     * ACC transaksi keranjang: pembayaran manual diterima, lalu tiap
     * barang diproses sendiri sendiri lewat CartFulfillmentService.
     */
    private function approveCart(Transaction $transaction)
    {
        $status = strtolower((string) $transaction->status);
        $items = $transaction->items;

        if ($status === 'success' && $items->isNotEmpty()
            && $items->every(fn ($item) => in_array(strtolower((string) $item->status), ['success', 'refunded'], true))) {
            return back()->with('info', 'Transaksi keranjang ini sudah selesai, semua barang sudah terkirim atau di-refund.');
        }

        if (in_array($status, ['failed', 'refunded'], true)) {
            return back()->with('warning', 'Transaksi keranjang ini sudah dibatalkan atau di-refund, tidak dapat di-ACC lagi.');
        }

        $transaction->update(['status' => 'processing']);
        $summary = \App\Services\CartFulfillmentService::fulfill($transaction->fresh());

        return back()->with('success', 'Pembayaran keranjang di-ACC dan barang diproses. ' . $this->cartSummaryMessage($transaction, $summary));
    }

    /**
     * Sync transaksi keranjang: jalankan ulang pemenuhan per barang,
     * menyinkronkan barang VIP yang diproses dan mencoba lagi barang
     * yang menunggu stok atau saldo provider.
     */
    private function syncCart(Transaction $transaction)
    {
        $status = strtolower((string) $transaction->status);

        if ($status === 'pending') {
            return back()->with('warning', 'Pembayaran keranjang ini belum diterima. Gunakan tombol ACC bila pembayaran manual sudah diterima.');
        }

        if (in_array($status, ['failed', 'refunded'], true)) {
            return back()->with('warning', 'Transaksi keranjang ini sudah dibatalkan atau di-refund, tidak ada yang perlu disinkronkan.');
        }

        $summary = \App\Services\CartFulfillmentService::fulfill($transaction);

        return back()->with('success', 'Status keranjang disinkronkan. ' . $this->cartSummaryMessage($transaction, $summary));
    }

    /**
     * Tandai semua barang keranjang yang belum terkirim sebagai sukses
     * manual. Komisi tetap terkredit per barang; notifikasi satu
     * produk tidak dikirim untuk keranjang.
     */
    private function manualSuccessCart(Transaction $transaction)
    {
        if (strtolower((string) $transaction->status) === 'refunded') {
            return back()->with('warning', 'Transaksi keranjang ini sudah di-refund, tidak dapat ditandai sukses.');
        }

        $marked = 0;
        foreach ($transaction->items as $item) {
            if (in_array(strtolower((string) $item->status), ['success', 'refunded'], true)) {
                continue;
            }
            \App\Services\CartFulfillmentService::markItemSuccess($transaction, $item);
            $marked++;
        }

        \App\Services\CartFulfillmentService::recomputeParentStatus($transaction->fresh());

        return back()->with('success', "Pesanan keranjang #{$transaction->id} ditandai SUKSES manual: {$marked} barang yang belum terkirim kini berstatus sukses.");
    }

    /**
     * Refund keranjang hanya untuk barang yang belum terkirim, agar
     * nominal barang yang sudah sampai ke pembeli tidak ikut kembali.
     */
    private function refundCart(Transaction $transaction)
    {
        if (strtolower((string) $transaction->status) === 'pending') {
            return back()->with('warning', 'Pembayaran keranjang ini belum diterima, tidak ada dana yang perlu di-refund.');
        }

        if (!$transaction->user_id || !$transaction->user) {
            return back()->with('error', "Transaksi keranjang #{$transaction->id} tidak terhubung dengan akun user terdaftar, tidak dapat di-refund ke Saldo Akun.");
        }

        $total = \App\Services\CartFulfillmentService::refundUndeliveredItems($transaction);

        if ($total <= 0) {
            return back()->with('info', 'Tidak ada barang keranjang yang perlu di-refund, semua barang sudah terkirim atau sudah di-refund sebelumnya.');
        }

        return back()->with('success', 'Dana sebesar Rp' . number_format($total, 0, ',', '.') . " untuk barang yang belum terkirim BERHASIL DI-REFUND ke Saldo Akun {$transaction->user->name}!");
    }

    /**
     * Tolak pesanan keranjang. Bila sudah ada barang terkirim,
     * penolakan diblokir agar barang terkirim tidak ikut batal;
     * admin diarahkan memakai refund untuk sisa barangnya.
     */
    private function rejectCart(Transaction $transaction)
    {
        $hasSuccess = $transaction->items->contains(
            fn ($item) => strtolower((string) $item->status) === 'success'
        );

        if ($hasSuccess) {
            return back()->with('warning', 'Pesanan keranjang ini sudah memiliki barang yang terkirim, tidak dapat ditolak. Gunakan tombol Refund untuk mengembalikan dana barang yang belum terkirim.');
        }

        \App\Services\CartFulfillmentService::cancelCart($transaction);

        return back()->with('error', "Pesanan keranjang #{$transaction->id} telah dibatalkan / ditolak.");
    }

    public function destroy($id)
    {
        $transaction = Transaction::find($id);
        if ($transaction) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('transaction_items')) {
                    \App\Models\TransactionItem::where('transaction_id', $transaction->id)->delete();
                }
            } catch (\Throwable $e) {}
            $transaction->delete();
            return back()->with('success', "Data transaksi #{$id} berhasil dihapus.");
        }

        $order = Order::where('order_number', $id)->first();
        if ($order) {
            $order->delete();
            return back()->with('success', "Data order software #{$id} berhasil dihapus.");
        }

        return back()->with('error', "Data transaksi tidak ditemukan.");
    }

    public function destroyCv($id)
    {
        try {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            foreach(['cv_educations', 'cv_experiences', 'cv_skills', 'cv_certificates', 'cv_projects', 'cv_internships', 'cv_organizations'] as $table) {
                try {
                    \Illuminate\Support\Facades\DB::table($table)->where('cv_id', $id)->delete();
                } catch (\Throwable $e) {}
            }
            \Illuminate\Support\Facades\DB::table('cvs')->where('id', $id)->orWhere('access_token', $id)->delete();
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            return back()->with('success', "Data pesanan CV berhasil dihapus.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            return back()->with('error', "Gagal menghapus data CV: " . $e->getMessage());
        }
    }

    public function clearAll(Request $request)
    {
        $type = $request->input('type', 'all');
        try {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            
            if ($type === 'topup' || $type === 'all') {
                try { \Illuminate\Support\Facades\DB::table('transactions')->delete(); } catch (\Throwable $e) {}
            }
            if ($type === 'software' || $type === 'all') {
                try { \Illuminate\Support\Facades\DB::table('orders')->delete(); } catch (\Throwable $e) {}
            }
            if ($type === 'cv' || $type === 'all') {
                foreach(['cv_educations', 'cv_experiences', 'cv_skills', 'cv_certificates', 'cv_projects', 'cv_internships', 'cv_organizations', 'cvs'] as $table) {
                    try {
                        \Illuminate\Support\Facades\DB::table($table)->delete();
                    } catch (\Throwable $e) {}
                }
            }
            
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');

            return back()->with('success', "Seluruh data riwayat transaksi lama (Top Up, Software, dan CV) berhasil dibersihkan!");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            return back()->with('error', "Gagal membersihkan data: " . $e->getMessage());
        }
    }

    public function approveDeposit($id)
    {
        $deposit = \App\Models\Deposit::with('user')->findOrFail($id);
        if ($deposit->status === 'success') {
            return back()->with('info', "Deposit #{$id} sudah disetujui sebelumnya.");
        }

        $deposit->update([
            'status' => 'success',
            'paid_at' => now(),
        ]);

        if ($deposit->user) {
            $deposit->user->increment('balance', $deposit->amount);
        }

        return back()->with('success', "Deposit #{$id} sebesar Rp" . number_format($deposit->amount, 0, ',', '.') . " berhasil disetujui! Saldo akun user " . ($deposit->user->name ?? 'User') . " telah bertambah.");
    }

    public function cancelDeposit($id)
    {
        $deposit = \App\Models\Deposit::findOrFail($id);
        $deposit->update(['status' => 'cancelled']);
        return back()->with('success', "Deposit #{$id} berhasil dibatalkan.");
    }

    public function destroyDeposit($id)
    {
        $deposit = \App\Models\Deposit::findOrFail($id);
        $deposit->delete();
        return back()->with('success', "Data deposit #{$id} berhasil dihapus.");
    }
}
