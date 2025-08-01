<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentSplitController;
use App\Http\Controllers\StripeWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Payment Split Routes
|--------------------------------------------------------------------------
|
| Routes for handling payment splits across multiple countries
|
*/

Route::prefix('payment-split')->group(function () {
    
    // Create payment intent with split recipients
    Route::post('/create-payment-intent', [PaymentSplitController::class, 'createPaymentIntent']);
    
    // Get payment split details
    Route::get('/payment/{paymentIntentId}', [PaymentSplitController::class, 'getPaymentSplit']);
    
    // Process transfers manually
    Route::post('/process-transfers/{paymentIntentId}', [PaymentSplitController::class, 'processTransfers']);
    
    // Get supported countries
    Route::get('/supported-countries', [PaymentSplitController::class, 'getSupportedCountries']);
    
});

/*
|--------------------------------------------------------------------------
| Connected Account Routes
|--------------------------------------------------------------------------
|
| Routes for managing Stripe connected accounts
|
*/

Route::prefix('connected-accounts')->group(function () {
    
    // Create connected account
    Route::post('/create', [PaymentSplitController::class, 'createConnectedAccount']);
    
    // Create account onboarding link
    Route::post('/create-link', [PaymentSplitController::class, 'createAccountLink']);
    
});

/*
|--------------------------------------------------------------------------
| Webhook Routes
|--------------------------------------------------------------------------
|
| Routes for handling Stripe webhooks (these should not require authentication)
|
*/

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])
    ->withoutMiddleware(['throttle:api'])
    ->name('stripe.webhook');