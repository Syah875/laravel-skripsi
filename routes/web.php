<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BenchmarkController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Home redirect
Route::get('/', function () {
    return redirect()->route('login');
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    
    // Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
    
    // Benchmark Routes
    Route::get('/benchmark', [BenchmarkController::class, 'index'])->name('benchmark');
    Route::post('/benchmark/run', [BenchmarkController::class, 'runTest'])->name('benchmark.run');
    Route::get('/benchmark/statistics', [BenchmarkController::class, 'getStatistics'])->name('benchmark.stats');
    Route::delete('/benchmark/clear', [BenchmarkController::class, 'clearBenchmarks'])->name('benchmark.clear');
});