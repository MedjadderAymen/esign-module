<?php

namespace Trae\ESign\Filament\Resources\Documents;

use Trae\ESign\Filament\Resources\Documents\Pages\CreateDocument;
use Trae\ESign\Filament\Resources\Documents\Pages\EditDocument;
use Trae\ESign\Filament\Resources\Documents\Pages\ListDocuments;
use Trae\ESign\Filament\Resources\Documents\Schemas\DocumentForm;
use Trae\ESign\Filament\Resources\Documents\Tables\DocumentsTable;
use Trae\ESign\Models\Document;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return DocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DocumentsTable::configure($table);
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
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}



