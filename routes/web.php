<?php

use App\Http\Controllers\BankController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BankController::class, 'dashboard'])->name('dashboard');
Route::get('/transfer', [BankController::class, 'transferForm'])->name('transfer');
Route::post('/transfer', [BankController::class, 'transferFunds'])->name('transfer.submit');
Route::get('/analytics', [BankController::class, 'analytics'])->name('analytics');
Route::get('/benchmark', [BankController::class, 'benchmark'])->name('benchmark');
