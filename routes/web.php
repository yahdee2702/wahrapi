<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/komponen', function () {
    return view('komponen');
})->name('komponen');
