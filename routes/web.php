<?php

use Illuminate\Support\Facades\Route;
use Trae\ESign\Http\Controllers\DocumentController;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::view('esign/signatures/create', 'esign::signatures.create')->name('esign.signatures.create');
    Route::view('esign/documents/create', 'esign::documents.create')->name('esign.documents.create');
    Route::get('esign/documents/{document}/sign', [DocumentController::class, 'sign'])->name('esign.documents.sign');
    Route::get('esign/documents/{document}/download', [DocumentController::class, 'download'])->name('esign.documents.download');
    Route::get('esign/documents/{document}/view', [DocumentController::class, 'view'])->name('esign.documents.view');
    Route::delete('esign/documents/{document}', [DocumentController::class, 'destroy'])->name('esign.documents.destroy');
});
