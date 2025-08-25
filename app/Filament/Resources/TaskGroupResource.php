<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskGroupResource\Pages;
use App\Filament\Resources\TaskGroupResource\RelationManagers\TaskTemplatesRelationManager;
use App\Models\TaskGroup;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class TaskGroupResource extends Resource
{
    protected static ?string $model = TaskGroup::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Task Management';

    protected static ?string $tenantOwnershipRelationshipName = 'factory';


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Textarea::make('description')
                    ->maxLength(65535),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('description')->limit(50),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])


            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('instantiate')
                    ->label('Instantiate Group')
                    ->visible(fn() => auth()->user()->hasRole('manager') || auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Manager'))
                    ->action(function ($record) {
                        foreach ($record->taskTemplates as $template) {
                            $newTemplate = $template->replicate();
                            $newTemplate->is_template = false;
                            $newTemplate->created_by = auth()->id();
                            $newTemplate->save();
                            // Optionally, attach to the group or perform other logic here
                        }
                        // The copy logic will go here in the next step
                    })
                    ->requiresConfirmation()
                    ->color('primary')
                    ->icon('heroicon-o-document-duplicate'),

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
            TaskTemplatesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTaskGroups::route('/'),
            'create' => Pages\CreateTaskGroup::route('/create'),
            'edit' => Pages\EditTaskGroup::route('/{record}/edit'),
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
