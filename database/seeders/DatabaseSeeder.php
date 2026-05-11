<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Income Categories
        Category::create(['name' => 'Salary', 'type' => 'income']);
        Category::create(['name' => 'Gift', 'type' => 'income']);
        Category::create(['name' => 'Investment', 'type' => 'income']);

        // Expense Categories
        Category::create(['name' => 'Food', 'type' => 'expense']);
        Category::create(['name' => 'Transportation', 'type' => 'expense']);
        Category::create(['name' => 'Shopping', 'type' => 'expense']);
        Category::create(['name' => 'Utilities', 'type' => 'expense']);
        Category::create(['name' => 'Rent', 'type' => 'expense']);
    }
}
