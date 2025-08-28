<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KPIResource\Pages;
use App\Models\KPI;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions;

class KPIResource extends Resource
{
    protected static ?string $model = KPI::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Admin Operations';
    protected static ?string $tenantOwnershipRelationshipName = 'factory';


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),Forms\Components\Select::make('department_id')
                    ->relationship(
                        'department',
                        'name',
                        fn ($query) => $query->where('factory_id', \Auth::user()->factory_id)
                    )
                    ->reactive()
                    ->required(),

                Forms\Components\Select::make('designation_id')
                    ->options(fn (callable $get) =>
                    \App\Models\Designation::where('department_id', $get('department_id'))
                        ->where('factory_id', \Auth::user()->factory_id)
                        ->pluck('name', 'id')
                    )
                    ->required()
                    ->disabled(fn (callable $get) => !$get('department_id'))
                    ->reactive(),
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
                Tables\Columns\TextColumn::make('name')
                ->searchable(),
                Tables\Columns\TextColumn::make('department.name')
                ->searchable(),
                Tables\Columns\TextColumn::make('designation.name')->label('Designation')
                ->searchable(),
                Tables\Columns\TextColumn::make('weightage')->label('Weightage (%)')
                ->sortable(),
            ])
            ->defaultGroup('department.name')
            ->actions([
                Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ViewAction::make(),
                ])->label('Actions'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKPIs::route('/'),
            'create' => Pages\CreateKPI::route('/create'),
            'edit' => Pages\EditKPI::route('/{record}/edit'),
            'view' => Pages\ViewKPI::route('/{record}'),
        ];
    }
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
