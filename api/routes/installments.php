<?php

use App\Http\Controllers\Payments\InstallmentPlanController;
use Illuminate\Support\Facades\Route;

/*
 * ATTENTION (classe de bug n°10) : ce fichier doit être chargé dans bootstrap/app.php, dans la closure `then:` :
 *     require base_path('routes/installments.php');
 * Sinon toutes ses routes répondent 404.
 */
Route::prefix('api/v1')->middleware(['api', 'auth:sanctum'])->group(function () {
    Route::get('/installment-plans/{plan}', [InstallmentPlanController::class, 'show'])->middleware('throttle:60,1');
    Route::post('/installments/{installment}/pay', [InstallmentPlanController::class, 'pay'])->middleware('throttle:10,1');
});
