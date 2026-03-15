<?php

namespace Trae\ESign\Filament\Resources\Documents\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                FileUpload::make('path')
                    ->label('Document')
                    ->required()
                    ->directory('documents')
                    ->openable()
                    ->downloadable(),
                Toggle::make('is_signed')
                    ->label('Signed')
                    ->default(false),
            ]);
    }
}



