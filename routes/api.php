<?php

use Illuminate\Http\Request;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Auth\AdminAuthController;
use App\Http\Controllers\Api\Auth\CustomerAuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PaymobWebhookController;
use Illuminate\Support\Facades\Route;



// Route::prefix('admin')->group(function(){
//     Route::post('/register', [AdminAuthController::class, 'register']);
//     Route::post('/login', [AdminAuthController::class, 'login']);
    
//     Route::middleware(['auth:sanctum', 'isAdmin'])->group(function () {
//         Route::post('/logout', [AdminAuthController::class, 'logout']);
      
//     });
// });

// Route::prefix('customer')->group(function(){
//     Route::post('/register', [CustomerAuthController::class, 'register']);
//     Route::post('/login', [CustomerAuthController::class, 'login']);
    
//     Route::middleware(['auth:sanctum', 'isCustomer'])->group(function () {
//         Route::post('/logout', [CustomerAuthController::class, 'logout']);
       
//     });
// });
// Route::apiResource('products', ProductController::class)->only(['index', 'show']);

// Route::get('/products/filter', [ProductController::class, 'filter']);

// Route::middleware(['auth:sanctum', 'permission:create products'])->group(function () {
//    Route::apiResource('products', ProductController::class)->except(['index', 'show']); // don't include index and show routes
   
  
//    Route::get('/products/admin', [ProductController::class, 'adminIndex']);
//    Route::post('/products/{product}/restore', [ProductController::class, 'undoDelete']);
//    Route::delete('/products/{product}/permanent', [ProductController::class, 'permanentDelete']);
// });
// Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);

// Route::middleware(['auth:sanctum', 'permission:create categories'])->group(function () {
//    Route::apiResource('categories', CategoryController::class)->except(['index', 'show']); // don't include index and show routes
// });



/*
|--------------------------------------------------------------------------
| ADMIN AUTH
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {

    Route::post('/register', [AdminAuthController::class, 'register']);
    Route::post('/login', [AdminAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'isAdmin'])->group(function () {

        Route::post('/logout', [AdminAuthController::class, 'logout']);

        /*
        |--------------------------------------------------------------------------
        | PRODUCTS
        |--------------------------------------------------------------------------
        */

        Route::post('/products', [ProductController::class, 'store'])
            ->middleware('permission:create products');

        Route::put('/products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:edit products');

        Route::delete('/products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:delete products');

        Route::get('/products/admin', [ProductController::class, 'adminIndex']);

        Route::post('/products/{product}/restore', [ProductController::class, 'undoDelete']);

        Route::delete('/products/{product}/force', [ProductController::class, 'permanentDelete']);

        /*
        |--------------------------------------------------------------------------
        | CATEGORIES
        |--------------------------------------------------------------------------
        */

        Route::post('/categories', [CategoryController::class, 'store'])
            ->middleware('permission:create categories');

        Route::put('/categories/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:edit categories');

        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:delete categories');
    });
});

/*
|--------------------------------------------------------------------------
| CUSTOMER AUTH
|--------------------------------------------------------------------------
*/

Route::prefix('customer')->group(function () {

    Route::post('/register', [CustomerAuthController::class, 'register']);

    Route::post('/login', [CustomerAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'isCustomer'])->group(function () {

        Route::post('/logout', [CustomerAuthController::class, 'logout']);
    });
});

/*
|--------------------------------------------------------------------------
| PUBLIC PRODUCTS
|--------------------------------------------------------------------------
*/

Route::get('/products', [ProductController::class, 'index']);

Route::get('/products/{product}', [ProductController::class, 'show']);

Route::get('/products/filter', [ProductController::class, 'filter']);

/*
|--------------------------------------------------------------------------
| PUBLIC CATEGORIES
|--------------------------------------------------------------------------
*/

Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/categories/{category}', [CategoryController::class, 'show']);

/*
|--------------------------------------------------------------------------
| CART
|--------------------------------------------------------------------------
*/


Route::middleware(['auth:sanctum', 'permission:create orders'])->prefix('cart')->group(function () {

     Route::get('/', [CartController::class, 'index']);

    Route::post('/', [CartController::class, 'store']);

    Route::put('/{cart}', [CartController::class, 'update']);

    Route::delete('/{cart}', [CartController::class, 'destroy']);

    /*
    |--------------------------------------------------------------------------
    | EXTRA CART FEATURES
    |--------------------------------------------------------------------------
    */

    Route::delete('/clear/all', [CartController::class, 'clear']);

    Route::post('/coupon/apply', [CartController::class, 'applyCoupon']);

});
Route::middleware(['auth:sanctum', 'permission:create orders'])->group(function () {

   // handle orders
   Route::post('/checkout', [CheckoutController::class, 'checkout']);
   Route::get('/orders', [CheckoutController::class, 'orderHistory']);
   Route::get('/orders/{id}', [CheckoutController::class, 'orderDetails']);

  
});
   // handle payment
   // Create payment (
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders/{order}/payments', [PaymentController::class, 'createPayment']);
});
Route::post('/payments/paymob/webhook', [PaymobWebhookController::class, 'handle']); 