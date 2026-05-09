<?php

use App\Http\Controllers\Api\V1\StorageObjectController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/buckets/{bucket}/objects', [StorageObjectController::class, 'store'])
            ->name('buckets.objects.store');

        Route::get('/objects/{object}', [StorageObjectController::class, 'show'])
            ->name('objects.show');

        Route::post('/objects/{object}/temporary-url', [StorageObjectController::class, 'temporaryUrl'])
            ->name('objects.temporary-url');

        Route::delete('/objects/{object}', [StorageObjectController::class, 'destroy'])
            ->name('objects.destroy');
    });

    Route::get('/objects/{object}/download', [StorageObjectController::class, 'download'])
        ->middleware('signed')
        ->name('objects.download');
});
