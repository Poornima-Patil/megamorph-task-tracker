<?php

namespace App\Filament\Resources\TaskOccurrenceResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\DateTimeColumn;
use App\Enums\TaskStatusEnum;

class StatusLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'statusLogs';
    protected static ?string $title = 'Status History';
    protected static ?string $recordTitleAttribute = 'status';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('status')
                ->options([
                    'pending' => 'Pending',
                    'completed' => 'Completed',
                    'delayed' => 'Delayed',
                    'missed' => 'Missed',
                ])
                ->required(),

            Forms\Components\Textarea::make('remarks')
                ->label('Remarks')
                ->rows(3)
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('user.name')
                    ->label('Changed By')
                    ->searchable(),

                TextColumn::make('assignedTo.first_name')
                    ->label('Assigned To'),

                TextColumn::make('old_status')
                    ->label('Old Status')
                    ->formatStateUsing(fn ($state) => TaskStatusEnum::tryFrom((int) $state)?->getLabel() ?? '-'),

                TextColumn::make('new_status')
                    ->label('New Status')
                    ->formatStateUsing(fn ($state) => TaskStatusEnum::tryFrom((int) $state)?->getLabel() ?? '-'),

                TextColumn::make('remarks'),
                TextColumn::make('created_at')
                    ->label('Changed At')
                    ->dateTime()
                    ->sortable(),

            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
