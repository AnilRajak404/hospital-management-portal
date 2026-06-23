<?php

use App\Http\Controllers\Landing;
use App\Http\Controllers\PaymentRazerpayController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware(
    "auth",
    "verified",
    "xss",
    "multi_tenant",
    "checkUserStatus",
    "check_subscription",
    "check_super_admin_role"
)->group(function () {
    Route::post("/razerpay-order-create", [
        PaymentRazerpayController::class,
        "RazerpayOrderCreate",
    ])->name("RazerpayOrderCreate");

    Route::post("/razerpay-pay-error", [
        PaymentRazerpayController::class,
        "Payerror",
    ])->name("Razerpay.Payerror");

    Route::post("/razerpay-pay-verify", [
        PaymentRazerpayController::class,
        "Verifypay",
    ])->name("Razerpay.Verifypay");
});
