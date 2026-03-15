<?php

namespace Trae\ESign\Filament\Resources\Signatures\Pages;

use Trae\ESign\Filament\Resources\Signatures\SignatureResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSignature extends EditRecord
{
    protected static string $resource = SignatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}



