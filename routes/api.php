<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['api'])->prefix('api/ai-bot')->name('ai-bot.api.')->group(function (): void {
    // Add package API routes here.
});