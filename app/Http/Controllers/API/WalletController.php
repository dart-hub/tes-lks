<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $wallets = $request->user()
            ->wallets()
            ->withCount('transactions')
            ->latest()
            ->get();

        return response()->json($wallets);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
        ]);

        $wallet = $request->user()->wallets()->create([
            'name' => $data['name'],
            'currency' => strtoupper($data['currency']),
            'balance' => 0,
        ]);

        return response()->json($wallet, 201);
    }

    public function show(Request $request, Wallet $wallet)
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);

        $wallet->load(['transactions.category']);
        $wallet->recalculateBalance();

        return response()->json($wallet);
    }

    public function update(Request $request, Wallet $wallet)
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'currency' => ['sometimes', 'required', 'string', 'max:10'],
        ]);

        if (isset($data['currency'])) {
            $data['currency'] = strtoupper($data['currency']);
        }

        $wallet->update($data);
        $wallet->recalculateBalance();

        return response()->json($wallet->fresh());
    }

    public function destroy(Request $request, Wallet $wallet)
    {
        abort_unless($wallet->user_id === $request->user()->id, 403);

        $wallet->delete();

        return response()->json(['message' => 'Wallet deleted']);
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'from_wallet_id' => ['required', 'different:to_wallet_id', 'exists:wallets,id'],
            'to_wallet_id' => ['required', 'exists:wallets,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'date' => ['nullable', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        $from = Wallet::findOrFail($data['from_wallet_id']);
        $to = Wallet::findOrFail($data['to_wallet_id']);
        abort_unless($from->user_id === $request->user()->id && $to->user_id === $request->user()->id, 403);
        abort_if($from->currency !== $to->currency, 422, 'Currency mismatch.');

        $amount = (float) $data['amount'];
        abort_if((float) $from->balance < $amount, 422, 'Insufficient balance.');

        $expenseCategory = \App\Models\Category::firstOrCreate(['name' => 'Transfer Out', 'type' => 'expense']);
        $incomeCategory = \App\Models\Category::firstOrCreate(['name' => 'Transfer In', 'type' => 'income']);

        \App\Models\Transaction::create([
            'wallet_id' => $from->id,
            'category_id' => $expenseCategory->id,
            'amount' => $amount,
            'date' => $data['date'] ?? now()->toDateString(),
            'note' => $data['note'] ?? "Transfer to {$to->name}",
        ]);

        \App\Models\Transaction::create([
            'wallet_id' => $to->id,
            'category_id' => $incomeCategory->id,
            'amount' => $amount,
            'date' => $data['date'] ?? now()->toDateString(),
            'note' => $data['note'] ?? "Transfer from {$from->name}",
        ]);

        $from->recalculateBalance();
        $to->recalculateBalance();

        return response()->json(['message' => 'Transfer success']);
    }
}
