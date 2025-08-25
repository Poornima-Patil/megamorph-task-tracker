<?php

namespace App\Filament\Resources;

use App\Models\User;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Factory;
use Filament\Resources\Resource;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Filament\Tables\Table;
use App\Filament\Resources\UserResource\Pages;
class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-user';
    protected static ?string $navigationGroup = 'Admin Operations';
    protected static ?string $tenantOwnershipRelationshipName = 'factory';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('first_name')->required(),
                Forms\Components\TextInput::make('last_name')->required(),
                Forms\Components\TextInput::make('email')->email()->required(),
                Forms\Components\TextInput::make('contact_number'),
                Forms\Components\Hidden::make('factory_id')
                    ->default(fn () => Auth::user()->factory_id)
                    ->required(),
                Forms\Components\Select::make('department_id')
                    ->label('Department')
                    ->options(fn ($get) =>
                    Department::where('factory_id', $get('factory_id') ?? Auth::user()->factory_id)
                        ->pluck('name', 'id')
                    )
                    ->required()
                    ->reactive(),
                Forms\Components\Select::make('designation_id')
                    ->label('Designation')
                    ->options(fn ($get) =>
                    Designation::where('department_id', $get('department_id'))
                        ->where('factory_id', $get('factory_id') ?? Auth::user()->factory_id)
                        ->pluck('name', 'id')
                    )
                    ->required()
                    ->reactive(),
                Forms\Components\TextInput::make('password')
                    ->password()
                    ->required()
                    ->dehydrateStateUsing(fn ($state) => bcrypt($state))
                    ->visibleOn('create'),
                Forms\Components\Toggle::make('is_approver')
                    ->label('Is Approver'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('first_name')->searchable(),
                Tables\Columns\TextColumn::make('last_name')->searchable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('department.name')->label('Department'),
                Tables\Columns\TextColumn::make('designation.name')->label('Designation'),
                Tables\Columns\TextColumn::make('factory.name')->label('Factory'),
                Tables\Columns\BooleanColumn::make('is_approver')->label('Is Approver'),
            ])
            ->filters([
                // Add filters if needed
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

    }

}
