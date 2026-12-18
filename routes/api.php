<?php

use App\Http\Controllers\McpController;
use Illuminate\Support\Facades\Route;

Route::post('/mcp', [McpController::class, 'handle'])->name('mcp.endpoint');
