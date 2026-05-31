<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    // Melihat daftar wishlist milik user
    public function index()
    {
        $wishlists = Wishlist::where('user_id', Auth::id())->latest()->get();

        $wishlists->transform(function ($wishlist) {
            $wishlist->status = $this->normalizeStatus($wishlist->status);
            return $wishlist;
        });

        return response()->json(['status' => 'success', 'data' => $wishlists]);
    }

    // Membuat item wishlist baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'target_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
            'status' => 'nullable|in:belum_terbeli,terbeli',
        ]);

        $wishlist = Wishlist::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'target_amount' => $request->target_amount,
            'notes' => $request->notes,
            'status' => $this->normalizeStatus($request->status ?? 'belum_terbeli'),
        ]);

        return response()->json(['status' => 'success', 'data' => $wishlist], 201);
    }

    // Update status wishlist jadi terbeli / belum terbeli
    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'nullable|in:belum_terbeli,terbeli',
            'name' => 'nullable|string|max:255',
            'target_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);
        $wishlist->update($request->only(['status', 'name', 'target_amount', 'notes']));

        return response()->json(['status' => 'success', 'data' => $wishlist]);
    }

    public function pay(Request $request, $id)
    {
        $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
        ]);

        $user = auth()->user();
        $wishlist = Wishlist::where('user_id', $user->id)->findOrFail($id);
        $wallet = $user->wallets()->findOrFail($request->wallet_id);

        if ($wallet->balance < $wishlist->target_amount) {
            return response()->json(['message' => 'Saldo dompet tidak mencukupi.'], 400);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($wishlist, $wallet, $user) {
            // 1. Kurangi saldo dompet
            $wallet->decrement('balance', $wishlist->target_amount);

            // 2. Buat riwayat transaksi (Expense)
            $user->transactions()->create([
                'wallet_id'        => $wallet->id,
                'type'             => 'expense',
                'category'         => 'Wishlist',
                'title'            => 'Pembelian Wishlist: ' . $wishlist->name,
                'amount'           => $wishlist->target_amount,
                'note'             => $wishlist->notes ?? 'Membeli impian',
                'transaction_date' => now(),
            ]);

            // 3. Update status wishlist
            $wishlist->update(['status' => 'terbeli']);
        });

        return response()->json([
            'message' => 'Wishlist berhasil dibayar dan tercatat di riwayat!',
            'data'    => $wishlist
        ]);
    }

    // Hapus wishlist
    public function destroy($id)
    {
        $wishlist = Wishlist::where('user_id', Auth::id())->findOrFail($id);
        $wishlist->delete();

        return response()->json(['status' => 'success', 'message' => 'Wishlist deleted']);
    }

    private function normalizeStatus(?string $status): string
    {
        return $status === 'terbeli' ? 'terbeli' : 'belum_terbeli';
    }
}