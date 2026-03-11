<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
use App\Http\Controllers\PublicationController;

// ✅ Routes publiques (tout le monde peut voir les publications validées)
Route::get('/publications', [PublicationController::class, 'index']);
Route::get('/publications/{id}', [PublicationController::class, 'show']);

// ✅ Routes protégées (faut être connecté)
Route::middleware('auth:sanctum')->group(function () {

    // Directeur
    Route::post('/publications', [PublicationController::class, 'store']);
    Route::put('/publications/{id}', [PublicationController::class, 'update']);
    Route::delete('/publications/{id}', [PublicationController::class, 'destroy']);
    Route::get('/mes-publications', [PublicationController::class, 'mesPublications']);
    Route::get('/dashboard/directeur', [PublicationController::class, 'dashboard']);

    // Admin
    Route::put('/publications/{id}/valider', [PublicationController::class, 'valider']);
    Route::get('/dashboard/admin', [PublicationController::class, 'dashboardAdmin']);
    Route::get('/ecoles', [\App\Http\Controllers\EcoleController::class, 'index']);
});
