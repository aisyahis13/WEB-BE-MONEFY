<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticController extends Controller
{
    public function getSummary(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $trend = $request->query('trend', 'weekly');
        $month = $request->query('month', now()->month);
        $year = $request->query('year', now()->year);
        $week = $request->query('week', 1);

        $incomeQuery = $user->transactions()->where('type', 'income');
        $expenseQuery = $user->transactions()->where('type', 'expense');

        $groupFormat = 'Y-m-d';
        
        if ($trend === 'weekly') {
            $startDay = ($week - 1) * 7 + 1;
            $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
            $startDay = min($startDay, $daysInMonth); // Prevent overflow
            
            $startDate = \Carbon\Carbon::create($year, $month, $startDay)->startOfDay();
            $endDay = min($startDay + 6, $daysInMonth);
            $endDate = \Carbon\Carbon::create($year, $month, $endDay)->endOfDay();

            $incomeQuery->whereBetween('transaction_date', [$startDate, $endDate]);
            $expenseQuery->whereBetween('transaction_date', [$startDate, $endDate]);
        } elseif ($trend === 'monthly') {
            $incomeQuery->whereMonth('transaction_date', $month)->whereYear('transaction_date', $year);
            $expenseQuery->whereMonth('transaction_date', $month)->whereYear('transaction_date', $year);
        } elseif ($trend === 'yearly') {
            $incomeQuery->whereYear('transaction_date', $year);
            $expenseQuery->whereYear('transaction_date', $year);
            $groupFormat = 'Y-m';
        }

        // Ambil semua data lalu grouping by format (Database Agnostic)
        $incomes = (clone $incomeQuery)->get();
        $expenses = (clone $expenseQuery)->get();

        $monthlyIncome = $incomes->groupBy(function($item) use ($groupFormat) {
            return \Carbon\Carbon::parse($item->transaction_date)->format($groupFormat);
        })->map(function($row) { return $row->sum('amount'); });

        $monthlyExpense = $expenses->groupBy(function($item) use ($groupFormat) {
            return \Carbon\Carbon::parse($item->transaction_date)->format($groupFormat);
        })->map(function($row) { return $row->sum('amount'); });

        $labels = [];
        $incomeData = [];
        $expenseData = [];

        if ($trend === 'weekly') {
            $startDay = ($week - 1) * 7 + 1;
            $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
            if ($startDay <= $daysInMonth) {
                $startDate = \Carbon\Carbon::create($year, $month, $startDay)->startOfDay();
                $endDay = min($startDay + 6, $daysInMonth);
                $daysInWeek = $endDay - $startDay + 1;
                
                for ($i = 0; $i < $daysInWeek; $i++) {
                    $date = (clone $startDate)->addDays($i);
                    $key = $date->format('Y-m-d');
                    $labels[] = $date->format('d M'); // e.g. 01 Aug
                    $incomeData[] = $monthlyIncome->get($key, 0);
                    $expenseData[] = $monthlyExpense->get($key, 0);
                }
            }
        } elseif ($trend === 'monthly') {
            $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
            $startOfMonth = \Carbon\Carbon::create($year, $month, 1)->startOfMonth();
            for ($i = 1; $i <= $daysInMonth; $i++) {
                $date = (clone $startOfMonth)->addDays($i - 1);
                $key = $date->format('Y-m-d');
                $labels[] = (string) $i;
                $incomeData[] = $monthlyIncome->get($key, 0);
                $expenseData[] = $monthlyExpense->get($key, 0);
            }
        } elseif ($trend === 'yearly') {
            $startOfYear = \Carbon\Carbon::create($year, 1, 1)->startOfYear();
            for ($i = 1; $i <= 12; $i++) {
                $date = (clone $startOfYear)->addMonths($i - 1);
                $key = $date->format('Y-m');
                $labels[] = $date->format('M'); // Jan, Feb...
                $incomeData[] = $monthlyIncome->get($key, 0);
                $expenseData[] = $monthlyExpense->get($key, 0);
            }
        }

        return response()->json([
            'total_income'  => $incomeQuery->sum('amount') ?? 0,
            'total_expense' => $expenseQuery->sum('amount') ?? 0,
            'total_balance' => $user->wallets()->sum('balance') ?? 0,
            'chart_labels'  => $labels,
            'chart_income'  => $incomeData,
            'chart_expense' => $expenseData,
        ]);
    }

    public function getTopCategories(Request $request)
    {
        $user = auth()->user();
        $trend = $request->query('trend', 'weekly');
        $month = $request->query('month', now()->month);
        $year = $request->query('year', now()->year);
        $week = $request->query('week', 1);

        $expenseQuery = $user->transactions()->where('type', 'expense');
        $incomeQuery = $user->transactions()->where('type', 'income');

        if ($trend === 'weekly') {
            $startDay = ($week - 1) * 7 + 1;
            $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
            $startDay = min($startDay, $daysInMonth);
            
            $startDate = \Carbon\Carbon::create($year, $month, $startDay)->startOfDay();
            $endDay = min($startDay + 6, $daysInMonth);
            $endDate = \Carbon\Carbon::create($year, $month, $endDay)->endOfDay();

            $expenseQuery->whereBetween('transaction_date', [$startDate, $endDate]);
            $incomeQuery->whereBetween('transaction_date', [$startDate, $endDate]);
        } elseif ($trend === 'monthly') {
            $expenseQuery->whereMonth('transaction_date', $month)->whereYear('transaction_date', $year);
            $incomeQuery->whereMonth('transaction_date', $month)->whereYear('transaction_date', $year);
        } elseif ($trend === 'yearly') {
            $expenseQuery->whereYear('transaction_date', $year);
            $incomeQuery->whereYear('transaction_date', $year);
        }

        // Expenses
        $totalExpense = (clone $expenseQuery)->sum('amount');
        $expenses = [];
        if ($totalExpense > 0) {
            $expenses = $expenseQuery->select('category as category_name', DB::raw('SUM(amount) as total_amount'))
                ->groupBy('category')->orderByDesc('total_amount')->take(5)->get();
            foreach ($expenses as $expense) {
                $expense->percentage = round(($expense->total_amount / $totalExpense) * 100);
            }
        }

        // Incomes
        $totalIncome = (clone $incomeQuery)->sum('amount');
        $incomes = [];
        if ($totalIncome > 0) {
            $incomes = $incomeQuery->select('category as category_name', DB::raw('SUM(amount) as total_amount'))
                ->groupBy('category')->orderByDesc('total_amount')->take(5)->get();
            foreach ($incomes as $income) {
                $income->percentage = round(($income->total_amount / $totalIncome) * 100);
            }
        }

        return response()->json([
            'expenses' => $expenses,
            'incomes' => $incomes,
            'total_expense' => $totalExpense,
            'total_income' => $totalIncome
        ]);
    }
}
