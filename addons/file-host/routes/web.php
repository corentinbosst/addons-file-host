<?php

/*
 * FileHost Addon for ClientXCMS V2
 * Author: Corentin WebSite
 * Year: 2026
 * License: Open Source
 *
 * Disclaimer: La maintenance de fonctionnement est assurée par Corentin WebSite.
 * En cas de modification du code par un tiers, l'auteur décline toute responsabilité
 * si le logiciel ne fonctionne plus correctement.
 */

use App\Addons\FileHost\Http\Controllers\FileHostPublicController;
use App\Addons\FileHost\Models\FileHost;
use Illuminate\Support\Facades\Route;

Route::get('/'.FileHost::PREFIX.'/{uuid}', [FileHostPublicController::class, 'download'])
    ->name('download')
    ->where('uuid', '[a-zA-Z0-9\.\-_]+(?:\/[a-zA-Z0-9\.\-_]+)*')
    ->withoutMiddleware([\App\Http\Middleware\MaintenanceMiddleware::class]);
