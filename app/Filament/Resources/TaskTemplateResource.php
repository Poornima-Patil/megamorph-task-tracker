<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskTemplateResource\Pages;
use App\Filament\Resources\TaskTemplateResource\RelationManagers;
use App\Models\TaskTemplate;
use Faker\Provider\Text;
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
use Filament\Forms\Components\CheckboxList;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions;
use App\Enums\TaskStatusEnum;

class TaskTemplateResource extends Resource
{
    protected static ?string $model = TaskTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Task Management';
    protected static ?string $tenantOwnershipRelationshipName = 'factory';


    public static function form(Form $form): Form
    {
        return $form->schema(static::getFormSchema());

    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Task Name')
                    ->searchable(),
                TextColumn::make('department.name')->label('Department')
                ->searchable(),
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

                        return match (true) {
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
                TextColumn::make('assignedUser.first_name')
                    ->label('Assigned To')
                    ->searchable()
                    ->sortable()
                    ->default('-')
                    ->getStateUsing(function (TaskTemplate $record) {
                        return $record->assignedUser?->first_name ?? '-';
                    }),
                IconColumn::make('approval_required')
                    ->label('Approval Required')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->default(false),
                TextColumn::make('approver_email')
                    ->label('Approver Email')
                    ->searchable()
                    ->default('-')

                    ->getStateUsing(function (TaskTemplate $record) {
                        return $record->approver_email ?? '-';
                    }),
                TextColumn::make('renewal_days_lead')
                    ->label('Renewal Lead (days)')
                    ->visible(function($record){
                          return $record && $record->taskTemplate?->is_renewal === true;
                    }),
                IconColumn::make('is_one_time')
                    ->boolean()
                    ->label('One Time'),
                TextColumn::make('status')
                ->formatStateUsing(function (TaskTemplate $record) {
                    return $record->status?->getlabel() ?? 'Unknown';
                }),
                TextColumn::make('priority.name')
                    ->label('Priority')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('required_documents')
                    ->label('Required Documents')
                    ->limit(30)
                    ->wrap()
                    ->default('-'),
                TextColumn::make('tags.name'),
            ])

            ->actions([
                Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ViewAction::make(),

                    Tables\Actions\Action::make('approve')
                        ->label('Approve')
                        ->color('success')
                        ->visible(fn ($record) =>
                            auth()->user()->hasRole('Super Admin') &&
                            (
                                ($record->status instanceof \App\Enums\TaskStatusEnum
                                    ? $record->status->value
                                    : $record->status
                                ) === \App\Enums\TaskStatusEnum::ApprovalPending->value
                            )
                        )
                        ->action(function ($record) {
                            $record->status = \App\Enums\TaskStatusEnum::Approved->value;
                            $record->save();
                        })
                        ->requiresConfirmation(),

                    Tables\Actions\Action::make('reject')
                        ->label('Reject')
                        ->color('danger')
                        ->visible(fn ($record) =>
                            auth()->user()->hasRole('Super Admin') &&
                            (
                                ($record->status instanceof \App\Enums\TaskStatusEnum
                                    ? $record->status->value
                                    : $record->status
                                ) === \App\Enums\TaskStatusEnum::ApprovalPending->value
                            )
                        )
                        ->form([
                            \Filament\Forms\Components\Textarea::make('reason')
                                ->label('Reason (optional)')
                                ->rows(2)
                                ->nullable(),
                        ])
                        ->action(function ($record, array $data) {
                            $record->status = \App\Enums\TaskStatusEnum::Rejected->value;
                            $record->save();
                            // Optionally store $data['reason']
                        })
                        ->requiresConfirmation(),
                ])
                    ->label('Actions')
                    ->icon('heroicon-m-ellipsis-vertical'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])->filters([
                Tables\Filters\SelectFilter::make('department')
                    ->relationship('department', 'name')
                    ->label('Department'),

                Tables\Filters\SelectFilter::make('priority')
                    ->relationship('priority', 'name')
                    ->label('Priority'),
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(TaskStatusEnum::cases())->mapWithKeys(fn ($status) => [
                        $status->value => $status->getlabel(),
                    ])->toArray())
                    ->label('Status'),
                Tables\Filters\SelectFilter::make('tags')
                    ->relationship('tags', 'name')
                    ->label('Tags'),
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
            'view' => Pages\ViewTaskTemplate::route('/{record}/view'),
            'edit' => Pages\EditTaskTemplate::route('/{record}/edit'),
        ];
    }
    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->where('is_template', false);
    }

    public static function getFormSchema(): array
    {
        return [
            \Filament\Forms\Components\TextInput::make('name')->required()->maxLength(255)
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),
            \Filament\Forms\Components\Textarea::make('description')->nullable()
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),

            \Filament\Forms\Components\Select::make('department_id')
                ->relationship('department', 'name',
                    modifyQueryUsing: fn ($query) =>
                    $query->where('factory_id', auth()->user()->factory_id))
                ->label('Department')
                ->required()
                ->searchable()
                ->reactive()
                ->preload(),

            \Filament\Forms\Components\Toggle::make('is_one_time')
                ->label('Is One Time')
                ->default(false)
                ->reactive(),

            \Filament\Forms\Components\Toggle::make('is_renewal')
                ->label('Is Renewal Task?')
                ->default(false)
                ->visible(fn ($get) => !$get('is_one_time'))
                ->reactive(),

            \Filament\Forms\Components\TextInput::make('renewal_lead_days')
                ->label('Renewal Days Lead')
                ->numeric()
                ->default(0)
                ->visible(fn($get) => $get('is_renewal') === true)
                ->helperText('Number of days before expiry to renew')
                ->required(fn($get) => $get('is_renewal') === true)
                ->reactive(),

            \Filament\Forms\Components\DatePicker::make('expiry_date')
                ->label('Expiry Date')
                ->visible(fn($get) => $get('is_renewal') === true)
                ->helperText('Set expiry date for renewal tasks only')
                ->reactive(),

            \Filament\Forms\Components\Section::make('Task Frequency')
                ->description('Set when this task should start and when it should repeat')
                ->schema([
                    \Filament\Forms\Components\DatePicker::make('start_date')
                        ->label('Start Date')
                        ->helperText('When should this task first occur?')
                        ->required()
                        ->reactive()
                        ->default(function ($get) {
                            if ($get('is_renewal') && $get('expiry_date') && $get('renewal_lead_days')) {
                                return \Carbon\Carbon::parse($get('expiry_date'))->subDays($get('renewal_lead_days'))->toDateString();
                            }
                            return null;
                        })
                        ->visible(fn($get) => $get('is_renewal') !== true)
                        ->disabled(fn($get) => $get('is_renewal')),

                    \Filament\Forms\Components\DatePicker::make('repeat_date')
                        ->label(fn($get) => $get('is_one_time') ? 'Target Completion Date' : 'Repeat Date')
                        ->helperText(fn($get) => $get('is_one_time') ? 'Set the target completion date for this one-time task.' : 'When should this task repeat next? The system will calculate the frequency from the difference.')
                        ->required()
                        ->after('start_date')
                        ->reactive()
                        ->visible(fn($get) => $get('is_renewal') !== true)
                        ->disabled(fn($record, $get) => ($record && $record->created_by !== auth()->id()) || $get('is_renewal'))
                        ->default(function ($get) {
                            if ($get('is_renewal') && $get('expiry_date') && $get('renewal_days_lead')) {
                                return \Carbon\Carbon::parse($get('expiry_date'))->subDays($get('renewal_days_lead'))->toDateString();
                            }
                            return null;
                        })
                        ->afterStateUpdated(function ($state, $get, $set) {
                            if ($state && $get('start_date') && !$get('is_one_time')) {
                                $startDate = \Carbon\Carbon::parse($get('start_date'));
                                $repeatDate = \Carbon\Carbon::parse($state);
                                $days = $startDate->diffInDays($repeatDate);

                                $frequency = match (true) {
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
                ])->columns(2),

            \Filament\Forms\Components\TextInput::make('acceptable_delay_days')
                ->label('Acceptable Delay (days)')
                ->numeric()
                ->default(0)
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),

            \Filament\Forms\Components\Toggle::make('active')->default(true)
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),

            \Filament\Forms\Components\Toggle::make('approval_required')
                ->label('Approval Required on Completion?')
                ->default(false)
                ->reactive()
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),

            \Filament\Forms\Components\Select::make('approver_email')
                ->label('Approver Email')

                ->options(
                    \App\Models\User::where('is_approver', true)
                        ->where('factory_id', auth()->user()->factory_id)
                        ->pluck('email', 'email')
                )                ->visible(fn($get) => $get('approval_required'))
                ->required(fn($get) => $get('approval_required'))
                ->searchable()
                ->helperText('Select the approver for this task template')
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),

            \Filament\Forms\Components\Select::make('assigned_to')
                ->label('Assigned To')
                ->relationship('assignedUser', 'first_name')
                ->options(function ($get) {
                    $departmentId = $get('department_id');
                    $factoryId = auth()->user()->factory_id;
                    if (!$departmentId || !$factoryId) {
                        return [];
                    }
                    return \App\Models\User::whereHas('departments', function ($query) use ($departmentId) {
                        $query->where('department_id', $departmentId);
                    })
                        ->where('factory_id', $factoryId)
                        ->get()
                        ->mapWithKeys(function ($user) {
                            return [$user->id => $user->first_name . ' ' . $user->last_name];
                        })
                        ->toArray();
                })
                ->preload()
                ->searchable()
                ->nullable()
                ->required(fn() => auth()->user()->hasRole('manager'))
                ->helperText('Assign this template to a user in your department'),


            CheckboxList::make('tags')
                ->label('Tags')
                ->relationship(
                    name: 'tags',
                    titleAttribute: 'name',
                    modifyQueryUsing: fn ($query) =>
                    $query->where('tags.factory_id', auth()->user()->factory_id) // 👈 disambiguated
                )
                ->saveRelationshipsUsing(function ($component, $state, $record) {
                    // wipe and re-attach with factory_id in pivot
                    $record->tags()->sync(
                        collect($state)->mapWithKeys(fn ($id) => [
                            $id => ['factory_id' => auth()->user()->factory_id],
                        ])->toArray()
                    );
                })
                ->searchable()
                ->bulkToggleable()
                ->columns(3)
                ->helperText('Select relevant tags for this task template'),
            Select::make('priority_id')
                ->label('Priority')
                ->relationship('priority', 'name',
                    modifyQueryUsing: fn ($query) =>
                    $query->where('factory_id', auth()->user()->factory_id))
                 ->searchable()
                ->preload()
                ->nullable()
                ->helperText('Set the priority for this task template')
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id() && !auth()->user()->hasRole('manager'))
                ->required(),
            TextInput::make('required_documents')
                ->label('Required Documents')
                ->nullable()
                ->helperText('Comma-separated list of required documents for this task to be considered complete')
                ->disabled(fn($record) => $record && $record->created_by !== auth()->id()),


        ];
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        $data['factory_id'] = auth()->user()->factory_id;
        return $data;
    }

    public static function mutateFormDataBeforeSave(array $data): array
    {
        $data['factory_id'] = auth()->user()->factory_id;
        return $data;
    }

}
