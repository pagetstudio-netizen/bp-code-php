<?php


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PpayprosWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/ppaypros/payment-callback', [PpayprosWebhookController::class, 'payment'])
    ->name('api.ppaypros.payment-callback');
Route::post('/ppaypros/payout-callback', [PpayprosWebhookController::class, 'payout'])
    ->name('api.ppaypros.payout-callback');
