<?php

use App\Http\Controllers\IdentityController;
use App\Http\Controllers\MonoController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AccessCheckMiddleware;
use Illuminate\Support\Facades\Route;


Route::middleware([AccessCheckMiddleware::class])->group(function () {
    Route::get("user", [UserController::class, "getUser"]);
    Route::group(["prefix" => "mono"], function () {
        Route::post("/initiate", [MonoController::class, "initiateBvn"]);
        Route::post("/verify", [MonoController::class, "verifyBvnOtp"]);
    });
    Route::post("identity/bvn", [MonoController::class, "getBvnDetails"]);
    Route::post("identity/nin", [MonoController::class, "getNinDetails"])->middleware(['throttle:sensitive']);
});