<?php

namespace App\Modules\Product\Providers;

use App\Modules\Product\Contracts\ProductCatalogInterface;
use App\Modules\Product\Services\ProductCatalog;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ProductServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProductCatalogInterface::class, ProductCatalog::class);
    }

    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../Routes/api.php');
            });
    }
}
