<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'wallet_id'        => 'required|exists:wallets,id',
            'title'            => 'required|string|max:255',
            'amount'           => 'required|numeric|min:1',
            'type'             => 'required|in:income,expense,transfer',
            'category'         => 'required|string',
            'transaction_date' => 'required|date',
            'to_wallet_id'     => 'required_if:type,transfer|nullable|exists:wallets,id',
            'note'             => 'nullable|string',
        ]);

        // ── Validasi transfer: wallet asal ≠ wallet tujuan ──
        if ($validated['type'] === 'transfer') {
            if ((string) $validated['wallet_id'] === (string) ($validated['to_wallet_id'] ?? '')) {
                return response()->json([
                    'message' => 'Wallet asal dan wallet tujuan tidak boleh sama!'
                ], 422);
            }

            // Pastikan wallet tujuan milik user yang sama (keamanan)
            $toWallet = Wallet::find($validated['to_wallet_id']);
            if (!$toWallet || $toWallet->user_id !== Auth::id()) {
                return response()->json([
                    'message' => 'Wallet tujuan tidak valid atau bukan milik Anda.'
                ], 403);
            }
        }

        $wallet = Wallet::findOrFail($validated['wallet_id']);

        // Cek Saldo (Early Return)
        if ($validated['type'] !== 'income' && $wallet->balance < $validated['amount']) {
            return response()->json(['message' => 'Saldo tidak cukup!'], 400);
        }


        try {
            // Kita simpan hasil transaction ke variabel $result
            $result = DB::transaction(function () use ($validated, $wallet) {
                $validated['user_id'] = Auth::id(); 
                $transaction = Transaction::create($validated);

                if ($validated['type'] === 'income') {
                    $wallet->increment('balance', $validated['amount']);
                } else {
                    $wallet->decrement('balance', $validated['amount']);
                    
                    if ($validated['type'] === 'transfer') {
                        Wallet::findOrFail($validated['to_wallet_id'])->increment('balance', $validated['amount']);
                    }
                }

                // Return datanya ke luar closure
                return $transaction;
            });

            $result->load('wallet:id,name_wallet'); 
        
            // Kalau mau narik wallet tujuan juga jika itu transfer:
            if ($result->type === 'transfer') {
                $result->load('destinationWallet:id,name_wallet');
            }

            // Response dikirim di luar closure transaksi
            return response()->json([
                'message' => 'Berhasil!',
                'data'    => $result
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal: ' . $e->getMessage()
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $period = $request->query('period', 'all');
        
        $query = $user->transactions()->with('wallet')->latest();

        if ($period === 'day') {
            $query->whereDate('transaction_date', today());
        } elseif ($period === 'week') {
            $query->whereBetween('transaction_date', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $query->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year);
        } elseif ($period === 'year') {
            $query->whereYear('transaction_date', now()->year);
        }

        return response()->json($query->get());
    }
}