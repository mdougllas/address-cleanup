<?php

use App\Http\Controllers\UploadAddressController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::post('/upload-addresses', [UploadAddressController::class, 'store'])->name('addresses.upload');
Route::get('/download-addresses/{session_id}', [UploadAddressController::class, 'download'])->name('addresses.download');
