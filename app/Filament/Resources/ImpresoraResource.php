<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ImpresoraResource\Pages;
use App\Filament\Resources\ImpresoraResource\RelationManagers;
use App\Models\Impresora;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ImpresoraResource extends Resource
{
    protected static ?string $model = Impresora::class;

    protected static ?string $navigationIcon = 'heroicon-o-printer';
    protected static ?string $navigationLabel = 'Impresoras';
    protected static ?string $modelLabel = 'Impresora';
    protected static ?string $pluralModelLabel = 'Impresoras';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('descripcion')
                    ->maxLength(255),
                Forms\Components\TextInput::make('sede_id')
                    ->numeric(),
                Forms\Components\TextInput::make('line_spacing')
                    ->label('Interlineado (dots ESC/POS)')
                    ->numeric()
                    ->default(65)
                    ->minValue(0)
                    ->maxValue(255)
                    ->required(),
                Forms\Components\Select::make('modo_impresion')
                    ->label('Modo de impresión')
                    ->options([
                        'escpos' => 'Texto ESC/POS (fuente interna)',
                        'bitimage' => 'Imagen TrueType (bitImage)',
                    ])
                    ->default('escpos')
                    ->required(),
                Forms\Components\Select::make('font')
                    ->label('Fuente ESC/POS')
                    ->options([
                        'FONT_A' => 'FONT_A (12x24, estándar)',
                        'FONT_B' => 'FONT_B (9x17, más pequeña)',
                    ])
                    ->default('FONT_A')
                    ->required(),
                Forms\Components\TextInput::make('font_size')
                    ->label('Tamaño de letra (px para bitImage)')
                    ->numeric()
                    ->default(16)
                    ->minValue(8)
                    ->maxValue(48)
                    ->required(),
                Forms\Components\Toggle::make('activo')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nombre')
                    ->searchable(),
                Tables\Columns\TextColumn::make('descripcion')
                    ->searchable(),
                Tables\Columns\TextColumn::make('sede_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('line_spacing')
                    ->label('Interlineado')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('modo_impresion')
                    ->label('Modo')
                    ->badge(),
                Tables\Columns\TextColumn::make('font')
                    ->label('Fuente ESC/POS')
                    ->badge(),
                Tables\Columns\TextColumn::make('font_size')
                    ->label('Tamaño (px)')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('activo')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListImpresoras::route('/'),
            'create' => Pages\CreateImpresora::route('/create'),
            'edit' => Pages\EditImpresora::route('/{record}/edit'),
        ];
    }
}
