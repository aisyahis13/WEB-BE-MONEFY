<?php 
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Transaction;
use Carbon\Carbon;

class WalletController extends Controller
{
    public function index()
    {
        $wallets = Wallet::where('user_id', Auth::id())->get(['id', 'name_wallet', 'balance', 'category']);
        return response()->json(['data' => $wallets]);
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name_wallet' => 'required|string|max:255',
                'balance'     => 'required|numeric|min:0',
                'category'    => 'required|string',
            ]);

            $wallet = Wallet::create([
                'user_id'     => Auth::id(),
                'name_wallet' => $request->name_wallet,
                'balance'     => $request->balance,
                'category'    => $request->category,
            ]);

            return response()->json([
                'message' => 'Berhasil!',
                'data'    => $wallet
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $wallet = Wallet::where('id', $id)
                        ->where('user_id', Auth::id())
                        ->first();

        if (!$wallet) {
            return response()->json(['message' => 'Wallet tidak ditemukan atau bukan milik Anda.'], 404);
        }

        $wallet->delete();

        return response()->json(['message' => 'Wallet berhasil dihapus.'], 200);
    }

    public function getDashboardSummary()
    {
       $userId = Auth::id();
        $now = Carbon::now();

        // 1. Total Saldo (Akumulasi semua wallet)
        $totalBalance = Wallet::where('user_id', $userId)->sum('balance');

        // 2. Total Pemasukan Bulan Ini
        $monthlyIncome = Transaction::where('user_id', $userId)
            ->where('type', 'income')
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('amount');

        // 3. Total Pengeluaran Bulan Ini
        $monthlyExpense = Transaction::where('user_id', $userId)
            ->where('type', 'expense')
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
            ->sum('amount');

        // 4. Daftar Wallet (untuk list di dashboard)
        $wallets = Wallet::where('user_id', $userId)->get();

        // 5. Transaksi Terakhir (Limit 5)
        $recentTransactions = Transaction::where('user_id', $userId)
            ->orderBy('transaction_date', 'desc')
            ->take(5)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'total_balance' => (float) $totalBalance,
                'monthly_income' => (float) $monthlyIncome,
                'monthly_expense' => (float) $monthlyExpense,
                'wallets' => $wallets,
                'recent_transactions' => $recentTransactions
            ]
        ]);
    }
}