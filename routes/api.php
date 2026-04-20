<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DirecteurController;
use App\Http\Controllers\DonateurController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\EcoleController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AgentController;
use App\Http\Controllers\QrCodeController;

// ══════════════════════════════════════════════════════
// ROUTES PUBLIQUES (sans authentification)
// ══════════════════════════════════════════════════════
Route::post('/register/directeur', [AuthController::class, 'registerDirecteur']);
Route::post('/register/donateur',  [AuthController::class, 'registerDonateur']);
Route::post('/login',              [AuthController::class, 'login']);
Route::post('/agent/login',        [AgentController::class, 'login']);
Route::post('/agent/candidature',  [AgentController::class, 'candidature']);

Route::get('/publications',        [PublicationController::class, 'index']);
Route::get('/publications/{id}',   [PublicationController::class, 'show']);
Route::get('/ecoles',              [EcoleController::class, 'index']);
Route::get('/ecoles/{id}',         [EcoleController::class, 'show']);
Route::get('/governorates', function () {
    return response()->json(\App\Models\Governorate::orderBy('name')->get());
});

// ══════════════════════════════════════════════════════
// ROUTES PROTÉGÉES (connecté)
// ══════════════════════════════════════════════════════
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me',      [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ── DIRECTEUR ──────────────────────────────────
    Route::prefix('directeur')->group(function () {
        Route::get('/dashboard',            [DirecteurController::class, 'dashboard']);
        Route::get('/profil',               [DirecteurController::class, 'profil']);
        Route::post('/profil',              [DirecteurController::class, 'updateProfil']);
        Route::get('/publications',         [DirecteurController::class, 'mesPublications']);
        Route::post('/publications',        [DirecteurController::class, 'creerPublication']);
        Route::post('/publications/{id}',   [DirecteurController::class, 'modifierPublication']);
        Route::delete('/publications/{id}', [DirecteurController::class, 'supprimerPublication']);
        Route::get('/dons',                 [DirecteurController::class, 'donsRecus']);
        Route::get('/dons/{id}',            [DirecteurController::class, 'detailDon']);
        Route::post('/qrcode/scanner',      [QrCodeController::class, 'scannerAgentQr']);
        Route::post('/dons/{id}/confirmer', [DirecteurController::class, 'confirmerReception']);
        Route::post('/dons/{id}/probleme',  [DirecteurController::class, 'signalerProbleme']);
        Route::get('/agents',               [DirecteurController::class, 'mesAgents']);
        Route::get('/agents/{id}',          [DirecteurController::class, 'detailAgent']);
    });

    // ── DONATEUR ───────────────────────────────────
    Route::prefix('donateur')->group(function () {
        Route::get('/dashboard',            [DonateurController::class, 'dashboard']);
        Route::get('/profil',               [DonateurController::class, 'profil']);
        Route::post('/profil',              [DonateurController::class, 'updateProfil']);
        Route::post('/dons',                [DonateurController::class, 'faireUnDon']);
        Route::get('/dons',                 [DonateurController::class, 'mesDons']);
        Route::get('/dons/{id}/qrcode',     [QrCodeController::class, 'getQrCodeDonateur']);
    });

    // ── AGENT ──────────────────────────────────────
    Route::prefix('agent')->group(function () {
        Route::get('/me',                   [AgentController::class, 'me']);
        Route::post('/logout',              [AgentController::class, 'logout']);
        Route::get('/dashboard',            [AgentController::class, 'dashboard']);
        Route::get('/dons',                 [AgentController::class, 'donsAssignes']);
        Route::get('/qrcode',               [QrCodeController::class, 'getQrCodeAgent']);
        Route::post('/qrcode/scanner',      [QrCodeController::class, 'scannerDonateurQr']);
        Route::post('/dons/{id}/collecter', [AgentController::class, 'confirmerCollecte']);
        Route::post('/dons/{id}/livrer',    [AgentController::class, 'confirmerLivraison']);
        Route::post('/change-password',     [AgentController::class, 'changePassword']);
    });

    // ── ADMIN ──────────────────────────────────────
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard',                         [AdminController::class, 'dashboard']);

        // Gestion directeurs
        Route::get('/directeurs',                        [AdminController::class, 'directeurs']);
        Route::put('/directeurs/{id}/approuver',         [AdminController::class, 'approuverDirecteur']);
        Route::put('/directeurs/{id}/rejeter',           [AdminController::class, 'rejeterDirecteur']);
        Route::get('/utilisateurs',                      [AdminController::class, 'utilisateurs']);

        // Gestion publications
        Route::get('/publications',                      [AdminController::class, 'publications']);
        Route::put('/publications/{id}/valider',         [AdminController::class, 'validerPublication']);
        Route::put('/publications/{id}/rejeter',         [AdminController::class, 'rejeterPublication']);

        // Gestion agents
        Route::get('/agents',                            [AdminController::class, 'agents']);
        Route::post('/agents',                           [AdminController::class, 'creerAgent']);

        // ✅ candidatures AVANT {id}
        Route::get('/agents/candidatures',               [AgentController::class, 'candidatures']);

        Route::put('/agents/{id}',                       [AdminController::class, 'modifierAgent']);
        Route::delete('/agents/{id}',                    [AdminController::class, 'supprimerAgent']);
        Route::put('/agents/{id}/approuver',             [AgentController::class, 'approuver']);
        Route::put('/agents/{id}/rejeter',               [AgentController::class, 'rejeter']);

        // Gestion dons
        Route::get('/dons',                              [AdminController::class, 'tousLesDons']);
        Route::get('/dons/{id}',                         [AdminController::class, 'detailDon']);
    });
});