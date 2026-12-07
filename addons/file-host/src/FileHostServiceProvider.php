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

namespace App\Addons\FileHost;

use App\Extensions\BaseAddonServiceProvider;
use Illuminate\Support\Facades\Log;

class FileHostServiceProvider extends BaseAddonServiceProvider
{
    protected string $uuid = 'file-host';

    /** Permission custom de l'addon, cohérente avec les contrôleurs. */
    private const PERMISSION = 'admin.file-host';

    public function register()
    {
    }

    public function boot()
    {
        $this->loadTranslations();
        $this->loadViews();
        $this->loadMigrations();

        if (\Illuminate\Support\Facades\File::exists(addon_path($this->uuid, 'routes/admin.php'))) {
            \Illuminate\Support\Facades\Route::middleware(['web', 'admin'])
                ->prefix(admin_prefix())
                ->name('admin.')
                ->group(addon_path($this->uuid, 'routes/admin.php'));
        }

        if (\Illuminate\Support\Facades\File::exists(addon_path($this->uuid, 'routes/web.php'))) {
            \Illuminate\Support\Facades\Route::middleware(['web'])
                ->name('file-host.')
                ->group(addon_path($this->uuid, 'routes/web.php'));
        }

        $this->registerSettingsItems();
    }

    protected function registerSettingsItems(): void
    {
        try {
            // Même permission que les contrôleurs pour éviter un lien visible menant à un 403.
            $this->app->make('settings')->addCardItem(
                'extensions',
                'file-host',
                'file-host::messages.title',
                'file-host::messages.subtitle',
                'bi bi-folder2-open',
                [\App\Addons\FileHost\Http\Controllers\Admin\FileHostController::class, 'index'],
                self::PERMISSION
            );
        } catch (\Exception $e) {
            Log::error("FileHost: Erreur menu: {$e->getMessage()}");
        }
    }
}
