<?php

use Arrocy\AiBot\Http\Controllers\AiBotController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->prefix('ai-bot')->name('ai-bot.')->group(function (): void {
    Route::get('/', [AiBotController::class, 'index'])->name('index');
    Route::post('/', [AiBotController::class, 'store'])->name('store');
    Route::post('/import', [AiBotController::class, 'import'])->name('import');
    Route::get('/export', [AiBotController::class, 'export'])->name('export');
    Route::get('/{aiBot}/edit', [AiBotController::class, 'edit'])->name('edit');
    Route::put('/{aiBot}', [AiBotController::class, 'update'])->name('update');
    Route::patch('/{aiBot}/toggle', [AiBotController::class, 'toggle'])->name('toggle');
    Route::delete('/{aiBot}', [AiBotController::class, 'destroy'])->name('destroy');
    Route::delete('/', [AiBotController::class, 'bulkDelete'])->name('bulk-destroy');
});