<?php

namespace Trae\ESign\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Trae\ESign\Livewire\CreateSignature;
use Trae\ESign\Livewire\ManageSignatures;
use Trae\ESign\Livewire\SignDocument;
use Trae\ESign\Livewire\UploadDocument;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;

class ESignServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Register config if we had one
    }

    public function boot()
    {
        // Load Routes
        $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');

        // Load Migrations
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // Load Views
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'esign');

        // Register Livewire Components
        Livewire::component('esign::create-signature', CreateSignature::class);
        Livewire::component('esign::manage-signatures', ManageSignatures::class);
        Livewire::component('esign::sign-document', SignDocument::class);
        Livewire::component('esign::upload-document', UploadDocument::class);

        // Publish configuration, views, etc.
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../resources/views' => resource_path('views/vendor/esign'),
            ], 'esign-views');

            $this->publishes([
                __DIR__ . '/../../database/migrations' => database_path('migrations'),
            ], 'esign-migrations');
        }
    }
}
