<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskTemplateResource\Pages;
use App\Filament\Resources\TaskTemplateResource\RelationManagers;
use App\Models\TaskTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;

class TaskTemplateResource extends Resource
{
    protected static ?string $model = TaskTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Task Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->required()->maxLength(255),
                Textarea::make('description')->nullable(),

                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->label('Department')
                    ->required(),

                Forms\Components\Section::make('Task Frequency')
                    ->description('Set when this task should start and when it should repeat')
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Start Date')
                            ->helperText('When should this task first occur?')
                            ->required()
                            ->default(now()),

                        DatePicker::make('repeat_date')
                            ->label('Repeat Date')
                            ->helperText('When should this task repeat next? The system will calculate the frequency from the difference.')
                            ->required()
                            ->after('start_date')
                            ->reactive()
                            ->afterStateUpdated(function ($state, $get, $set) {
                                if ($state && $get('start_date')) {
                                    $startDate = \Carbon\Carbon::parse($get('start_date'));
                                    $repeatDate = \Carbon\Carbon::parse($state);
                                    $days = $startDate->diffInDays($repeatDate);
                                    
                                    $frequency = match(true) {
                                        $days === 1 => 'Daily',
                                        $days === 7 => 'Weekly',
                                        $days === 14 => 'Bi-weekly',
                                        $days === 30 || $days === 31 => 'Monthly',
                                        $days === 365 || $days === 366 => 'Yearly',
                                        default => "Every {$days} days"
                                    };
                                    
                                    $set('calculated_frequency', $frequency);
                                }
                            }),

                        Forms\Components\Placeholder::make('calculated_frequency')
                            ->label('Calculated Frequency')
                            ->content(function ($get) {
                                if (!$get('start_date') || !$get('repeat_date')) {
                                    return 'Please select both dates to see frequency';
                                }
                                
                                $startDate = \Carbon\Carbon::parse($get('start_date'));
                                $repeatDate = \Carbon\Carbon::parse($get('repeat_date'));
                                $days = $startDate->diffInDays($repeatDate);
                                
                                return match(true) {
                                    $days === 1 => 'Daily (Every day)',
                                    $days === 7 => 'Weekly (Every 7 days)',
                                    $days === 14 => 'Bi-weekly (Every 14 days)',
                                    $days === 30 || $days === 31 => 'Monthly (Every ~30 days)',
                                    $days === 365 || $days === 366 => 'Yearly (Every ~365 days)',
                                    default => "Every {$days} days"
                                };
                            }),
                    ])->columns(2),

                TextInput::make('acceptable_delay_days')
                    ->label('Acceptable Delay (days)')
                    ->numeric()
                    ->default(0),

                Toggle::make('active')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('department.name')->label('Department'),
                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->date(),
                TextColumn::make('repeat_date')
                    ->label('Next Repeat')
                    ->date(),
                TextColumn::make('frequency_display')
                    ->label('Frequency')
                    ->getStateUsing(function (TaskTemplate $record) {
                        if (!$record->start_date || !$record->repeat_date) {
                            return 'Not set';
                        }
                        
                        $days = $record->getFrequencyDays();
                        
                        return match(true) {
                            $days === 1 => 'Daily',
                            $days === 7 => 'Weekly',
                            $days === 14 => 'Bi-weekly',
                            $days === 30 || $days === 31 => 'Monthly',
                            $days === 365 || $days === 366 => 'Yearly',
                            default => "Every {$days} days"
                        };
                    }),
                TextColumn::make('acceptable_delay_days')->label('Grace (days)'),
                IconColumn::make('active')->boolean(),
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
            'index' => Pages\ListTaskTemplates::route('/'),
            'create' => Pages\CreateTaskTemplate::route('/create'),
            'edit' => Pages\EditTaskTemplate::route('/{record}/edit'),
        ];
    }
}
