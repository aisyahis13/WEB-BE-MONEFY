<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function index()
    {
        $bills = auth()->user()->bills()->orderBy('due_date', 'asc')->get();
        return response()->json($bills);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'provider'       => 'required|string',
            'account_number' => 'required|string',
            'amount'         => 'required|numeric',
            'due_date'       => 'required|date',
            'cycle'          => 'nullable|string',
        ]);

        $bill = auth()->user()->bills()->create($data);

        return response()->json($bill, 201);
    }

    public function update(Request $request, $id)
    {
        $bill = auth()->user()->bills()->findOrFail($id);
        $bill->update($request->all());

        return response()->json($bill);
    }

    public function pay(Request $request, $id)
    {
        $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
        ]);

        $user = auth()->user();
        $bill = $user->bills()->findOrFail($id);
        $wallet = $user->wallets()->findOrFail($request->wallet_id);

        if ($wallet->balance < $bill->amount) {
            return response()->json(['message' => 'Saldo dompet tidak mencukupi.'], 400);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($bill, $wallet, $user) {
            // 1. Kurangi saldo dompet
            $wallet->decrement('balance', $bill->amount);

            // 2. Buat riwayat transaksi (Expense)
            $user->transactions()->create([
                'wallet_id'        => $wallet->id,
                'type'             => 'expense',
                'category'         => 'Bills',
                'title'            => 'Pembayaran Tagihan: ' . $bill->provider,
                'amount'           => $bill->amount,
                'note'             => 'Tagihan Nomor: ' . $bill->account_number,
                'transaction_date' => now(),
            ]);

            // 3. Update status bill
            $bill->update(['status' => 'paid']);
        });

        return response()->json([
            'message' => 'Tagihan berhasil dibayar dan tercatat di riwayat!',
            'bill'    => $bill
        ]);
    }

    public function destroy($id)
    {
        $bill = auth()->user()->bills()->findOrFail($id);
        $bill->delete();

        return response()->json(['message' => 'Bill deleted']);
    }
}
