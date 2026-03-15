<?php

namespace Trae\ESign\Filament\Resources\Signatures;

use Trae\ESign\Filament\Resources\Signatures\Pages\CreateSignature;
use Trae\ESign\Filament\Resources\Signatures\Pages\EditSignature;
use Trae\ESign\Filament\Resources\Signatures\Pages\ListSignatures;
use Trae\ESign\Filament\Resources\Signatures\Schemas\SignatureForm;
use Trae\ESign\Filament\Resources\Signatures\Tables\SignaturesTable;
use Trae\ESign\Models\Signature;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SignatureResource extends Resource
{
    protected static ?string $model = Signature::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SignatureForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SignaturesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSignatures::route('/'),
            'create' => CreateSignature::route('/create'),
            'edit' => EditSignature::route('/{record}/edit'),
        ];
    }
}



