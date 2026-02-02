<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionExportController extends Controller
{
    public function export(Request $request)
    {
        $userId = auth()->id();
        $from = $request->get('from');
        $until = $request->get('until');
        $type = $request->get('type');

        $query = Transaction::where('user_id', $userId)
            ->orderBy('date', 'desc');

        if ($from) {
            $query->whereDate('date', '>=', $from);
        }
        if ($until) {
            $query->whereDate('date', '<=', $until);
        }
        if ($type) {
            $query->where('type', $type);
        }

        $transactions = $query->get();

        $totalIncome = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        $clubName = auth()->user()->club_name ?? 'Mon Club';

        return view('exports.transactions', compact(
            'transactions',
            'totalIncome',
            'totalExpense',
            'balance',
            'clubName',
            'from',
            'until',
            'type'
        ));
    }
}
