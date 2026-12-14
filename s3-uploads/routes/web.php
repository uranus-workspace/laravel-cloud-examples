<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DocumentController::class, 'index']);
Route::post('/documents', [DocumentController::class, 'store']);
Route::post('/documents/presign', [DocumentController::class, 'presign']);
Route::post('/documents/confirm', [DocumentController::class, 'confirm']);
Route::get('/documents/{document}', [DocumentController::class, 'show']);
