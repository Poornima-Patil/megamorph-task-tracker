<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KPIResource\Pages;
use App\Models\KPI;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class KPIResource extends Resource
{
    protected static ?string $model = KPI::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Admin Operations';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('designation_id')
                    ->relationship('designation', 'name')
                    ->required(),
                Forms\Components\Textarea::make('description'),
                Forms\Components\TextInput::make('weightage')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->maxValue(100),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('designation.name')->label('Designation'),
                Tables\Columns\TextColumn::make('weightage')->label('Weightage (%)'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKPIs::route('/'),
            'create' => Pages\CreateKPI::route('/create'),
            'edit' => Pages\EditKPI::route('/{record}/edit'),
        ];
    }
}
