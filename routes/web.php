<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PedidoImportController;

Route::get('/pedidos/import', [PedidoImportController::class, 'showForm'])->name('pedidos.import.form');
Route::post('/pedidos/import', [PedidoImportController::class, 'import'])->name('pedidos.import');
Route::delete('/pedidos/truncate', [PedidoImportController::class, 'truncate'])->name('pedidos.truncate');
