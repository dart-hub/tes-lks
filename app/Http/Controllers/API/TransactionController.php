<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::query()
            ->whereHas('wallet', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['wallet', 'category'])
            ->latest('date')
            ->latest('id')
            ->get();

        return response()->json($transactions);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'wallet_id' => ['required', 'exists:wallets,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        $wallet = Wallet::findOrFail($data['wallet_id']);
        abort_unless($wallet->user_id === $request->user()->id, 403);

        $category = Category::findOrFail($data['category_id']);
        abort_unless(in_array($category->type, ['income', 'expense'], true), 422);

        $transaction = Transaction::create($data);
        $wallet->recalculateBalance();

        return response()->json($transaction->load(['wallet', 'category']), 201);
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->wallet->user_id === $request->user()->id, 403);

        return response()->json($transaction->load(['wallet', 'category']));
    }

    public function update(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->wallet->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'wallet_id' => ['sometimes', 'required', 'exists:wallets,id'],
            'category_id' => ['sometimes', 'required', 'exists:categories,id'],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'date' => ['sometimes', 'required', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        if (isset($data['wallet_id'])) {
            $newWallet = Wallet::findOrFail($data['wallet_id']);
            abort_unless($newWallet->user_id === $request->user()->id, 403);
        }

        if (isset($data['category_id'])) {
            $category = Category::findOrFail($data['category_id']);
            abort_unless(in_array($category->type, ['income', 'expense'], true), 422);
        }

        $oldWallet = $transaction->wallet;
        $transaction->update($data);

        $oldWallet->recalculateBalance();
        $transaction->wallet->recalculateBalance();

        return response()->json($transaction->fresh()->load(['wallet', 'category']));
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->wallet->user_id === $request->user()->id, 403);

        $wallet = $transaction->wallet;
        $transaction->delete();
        $wallet->recalculateBalance();

        return response()->json(['message' => 'Transaction deleted']);
    }
}
