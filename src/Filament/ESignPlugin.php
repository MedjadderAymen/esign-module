<?php

namespace Trae\ESign\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Trae\ESign\Filament\Resources\Documents\DocumentResource;
use Trae\ESign\Filament\Resources\Signatures\SignatureResource;

class ESignPlugin implements Plugin
{
    public function getId(): string
    {
        return 'trae-esign';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                DocumentResource::class,
                SignatureResource::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public static function make(): static
    {
        return app(static::class);
    }
}
