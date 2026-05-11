<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/map', function () {
    return view('modules.map');
})->name('map');

Route::get('/news', function () {
    return view('modules.news');
})->name('news');

Route::get('/finance', function () {
    return view('modules.finance');
})->name('finance');
