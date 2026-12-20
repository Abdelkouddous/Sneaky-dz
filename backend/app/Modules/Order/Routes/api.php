<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Order\Controllers\OrderController;

Route::prefix('v1/orders')->group(function () {
    Route::post('/', [OrderController::class, 'store'])
        ->middleware('throttle:orders');

    Route::get('/{token}', [OrderController::class, 'show'])
        ->middleware('throttle:api');
});
