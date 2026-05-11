<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'currency', 'balance'];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function recalculateBalance(): void
    {
        $income = $this->transactions()->whereHas('category', function ($query) {
            $query->where('type', 'income');
        })->sum('amount');

        $expense = $this->transactions()->whereHas('category', function ($query) {
            $query->where('type', 'expense');
        })->sum('amount');

        $this->balance = $income - $expense;
        $this->save();
    }
}
