<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AnalyzerController;
use App\Http\Controllers\HistoryController;

Route::get('/', [AnalyzerController::class, 'index'])->name('home');
Route::post('/analyze', [AnalyzerController::class, 'analyze'])->name('analyze');

Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
Route::delete('/history/{id}', [HistoryController::class, 'destroy'])->name('history.destroy');
