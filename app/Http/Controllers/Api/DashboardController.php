<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller{

    public function getSummary(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $period = $request->query('period', 'all');

        $incomeQuery = $user->transactions()->where('type', 'income');
        $expenseQuery = $user->transactions()->where('type', 'expense');

        if ($period === 'day') {
            $incomeQuery->whereDate('transaction_date', today());
            $expenseQuery->whereDate('transaction_date', today());
        } elseif ($period === 'week') {
            $incomeQuery->whereBetween('transaction_date', [now()->startOfWeek(), now()->endOfWeek()]);
            $expenseQuery->whereBetween('transaction_date', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $incomeQuery->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year);
            $expenseQuery->whereMonth('transaction_date', now()->month)->whereYear('transaction_date', now()->year);
        } elseif ($period === 'year') {
            $incomeQuery->whereYear('transaction_date', now()->year);
            $expenseQuery->whereYear('transaction_date', now()->year);
        }

        return response()->json([
        'user'               => $user,
        'total_balance'      => $user->wallets()->sum('balance'), // Balance usually shows current total, not filtered
        'total_income'       => $incomeQuery->sum('amount'),
        'total_expense'      => $expenseQuery->sum('amount'),
        'total_transactions' => $user->transactions()->count(),
        ]);
    }

    public function getTransactions(Request $request)
    {
        $user = auth()->user();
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