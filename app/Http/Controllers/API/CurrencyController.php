<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;

class CurrencyController extends Controller
{
    public function index()
    {
        return response()->json([
            ['code' => 'IDR', 'name' => 'Indonesian Rupiah'],
            ['code' => 'USD', 'name' => 'US Dollar'],
            ['code' => 'EUR', 'name' => 'Euro'],
            ['code' => 'JPY', 'name' => 'Japanese Yen'],
            ['code' => 'SGD', 'name' => 'Singapore Dollar'],
        ]);
    }
}
