<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\PeopleController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::get('/up', fn () => 'ok');
Route::view('/', 'app');
Route::view('/b/{token}', 'app');
Route::get('/b/{bill:token}/{kind}', [BillController::class, 'picture'])->whereIn('kind', ['photo', 'qr'])->middleware(SubstituteBindings::class);

// No cookies and no sessions. A bill's address lets people see it, and the X-Key header says who is asking.
Route::prefix('api')->middleware(['throttle:bill', SubstituteBindings::class])->scopeBindings()->group(function () {
    Route::post('bills', [BillController::class, 'store'])->middleware('throttle:new-bill');
    Route::get('bills/{bill:token}', [BillController::class, 'show']);
    Route::put('bills/{bill:token}', [BillController::class, 'update']);
    Route::delete('bills/{bill:token}', [BillController::class, 'destroy']);
    Route::post('bills/{bill:token}/qr', [BillController::class, 'storeQr']);
    Route::delete('bills/{bill:token}/qr', [BillController::class, 'destroyQr']);
    Route::post('bills/{bill:token}/people', [PeopleController::class, 'store']);
    Route::delete('bills/{bill:token}/people/{person}', [PeopleController::class, 'destroy']);
    Route::put('bills/{bill:token}/people/{person}/picks/{line}', [PeopleController::class, 'pick'])->withoutScopedBindings();
    Route::put('bills/{bill:token}/people/{person}/paid', [PeopleController::class, 'paid']);
});
