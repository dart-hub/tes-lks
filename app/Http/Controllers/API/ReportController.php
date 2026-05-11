<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request)
    {
        $rows = Transaction::query()
            ->select([
                'categories.type',
                'categories.name',
                DB::raw('SUM(transactions.amount) as total'),
            ])
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->join('wallets', 'wallets.id', '=', 'transactions.wallet_id')
            ->where('wallets.user_id', $request->user()->id)
            ->groupBy('categories.type', 'categories.name')
            ->orderBy('categories.type')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'income' => $rows->where('type', 'income')->values(),
            'expense' => $rows->where('type', 'expense')->values(),
        ]);
    }
}
