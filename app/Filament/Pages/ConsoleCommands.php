<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use App\Models\Factory;

class ConsoleCommands extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-command-line';
    protected static string $view = 'filament.pages.console-commands';
    protected static ?string $title = 'Console Commands';
    protected static ?string $navigationLabel = 'Console Commands';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 999;

    public ?array $generateData = [];
    public ?array $markDelayedData = [];
    public ?array $notificationsData = [];
    public string $commandOutput = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->hasRole('Super Admin') ?? false;
    }

    public function mount(): void
    {
        $this->generateData = [
            'days' => 7,
            'factory_id' => Auth::user()->factory_id,
        ];

        $this->markDelayedData = [
            'dry_run' => true,
            'factory_id' => Auth::user()->factory_id,
        ];

        $this->notificationsData = [
            'type' => 'all',
            'test_mode' => true,
            'factory_id' => Auth::user()->factory_id,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateOccurrences')
                ->label('Generate Task Occurrences')
                ->icon('heroicon-o-play')
                ->color('primary')
                ->form([
                    Section::make('Generate Task Occurrences')
                        ->description('Generate task occurrences for a specified number of days ahead')
                        ->icon('heroicon-o-calendar')
                        ->schema([
                            TextInput::make('days')
                                ->label('Days Ahead')
                                ->helperText('Number of days ahead to generate tasks for (1-365)')
                                ->required()
                                ->numeric()
                                ->minValue(1)
                                ->maxValue(365)
                                ->default(7),

                            Select::make('factory_id')
                                ->label('Factory')
                                ->helperText('Leave empty to use your assigned factory')
                                ->options(Factory::pluck('name', 'id'))
                                ->placeholder('Use your factory (' . (Auth::user()->factory?->name ?? 'Not Set') . ')')
                                ->default(Auth::user()->factory_id),
                        ])
                ])
                ->action(function (array $data) {
                    $this->executeGenerateOccurrences($data);
                }),

            Action::make('markDelayed')
                ->label('Mark Delayed Tasks')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->form([
                    Section::make('Mark Delayed Tasks')
                        ->description('Mark task occurrences as delayed if they are past due date + acceptable delay days')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->schema([
                            Toggle::make('dry_run')
                                ->label('Dry Run Mode')
                                ->helperText('Preview changes without applying them')
                                ->default(true),

                            Select::make('factory_id')
                                ->label('Factory')
                                ->helperText('Leave empty to use your assigned factory')
                                ->options(Factory::pluck('name', 'id'))
                                ->placeholder('Use your factory (' . (Auth::user()->factory?->name ?? 'Not Set') . ')')
                                ->default(Auth::user()->factory_id),
                        ])
                ])
                ->action(function (array $data) {
                    $this->executeMarkDelayed($data);
                }),

            Action::make('sendNotifications')
                ->label('Send Task Notifications')
                ->icon('heroicon-o-bell')
                ->color('success')
                ->form([
                    Section::make('Send Task Notifications')
                        ->description('Send email and WhatsApp notifications for tasks (reminders, overdue notices)')
                        ->icon('heroicon-o-bell')
                        ->schema([
                            Select::make('type')
                                ->label('Notification Type')
                                ->required()
                                ->options([
                                    'reminder' => 'Reminder (24h before due)',
                                    'overdue' => 'Overdue Notifications',
                                    'all' => 'All Notifications (Reminder + Overdue)',
                                ])
                                ->default('all')
                                ->helperText('Choose which type of notifications to send'),

                            Toggle::make('test_mode')
                                ->label('Test Mode')
                                ->helperText('Enable to prevent sending actual emails (WhatsApp messages will still be sent)')
                                ->default(true),

                            Select::make('factory_id')
                                ->label('Factory')
                                ->helperText('Leave empty to use your assigned factory')
                                ->options(Factory::pluck('name', 'id'))
                                ->placeholder('Use your factory (' . (Auth::user()->factory?->name ?? 'Not Set') . ')')
                                ->default(Auth::user()->factory_id),

                            TextInput::make('user_id')
                                ->label('Specific User ID (Optional)')
                                ->helperText('Send notifications only for this specific user ID')
                                ->numeric()
                                ->placeholder('Leave empty for all users'),
                        ])
                ])
                ->action(function (array $data) {
                    $this->executeTaskNotifications($data);
                }),
        ];
    }

    public function executeGenerateOccurrences(array $data): void
    {
        try {
            // Get the actual form data from the action
            $days = $data['days'] ?? 7;
            $factoryId = $data['factory_id'] ?? Auth::user()->factory_id;

            $this->commandOutput = "Executing: tasks:generate-occurrences\n";
            $this->commandOutput .= "Parameters: --days={$days}";

            if (!empty($factoryId)) {
                $this->commandOutput .= " --factory={$factoryId}";
            }

            $this->commandOutput .= "\n\n";

            $options = ['--days' => $days];
            if (!empty($factoryId)) {
                $options['--factory'] = $factoryId;
            }

            $exitCode = Artisan::call('tasks:generate-occurrences', $options);
            $output = Artisan::output();

            $this->commandOutput .= $output;

            if ($exitCode === 0) {
                Notification::make()
                    ->title('Success')
                    ->body('Task occurrences generated successfully')
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Command Failed')
                    ->body('The command completed with errors')
                    ->warning()
                    ->send();
            }

        } catch (\Exception $e) {
            $this->commandOutput .= "\nError: " . $e->getMessage();

            Notification::make()
                ->title('Error')
                ->body('An error occurred while executing the command: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function executeMarkDelayed(array $data): void
    {
        try {
            // Get the actual form data from the action
            $dryRun = $data['dry_run'] ?? true;
            $factoryId = $data['factory_id'] ?? Auth::user()->factory_id;

            $this->commandOutput = "Executing: tasks:mark-delayed\n";
            $this->commandOutput .= "Parameters:";

            if ($dryRun) {
                $this->commandOutput .= " --dry-run";
            }

            if (!empty($factoryId)) {
                $this->commandOutput .= " --factory={$factoryId}";
            }

            $this->commandOutput .= "\n\n";

            $options = [];
            if ($dryRun) {
                $options['--dry-run'] = true;
            }
            if (!empty($factoryId)) {
                $options['--factory'] = $factoryId;
            }

            $exitCode = Artisan::call('tasks:mark-delayed', $options);
            $output = Artisan::output();

            $this->commandOutput .= $output;

            if ($exitCode === 0) {
                $message = $dryRun ? 'Dry run completed successfully' : 'Tasks marked as delayed successfully';
                Notification::make()
                    ->title('Success')
                    ->body($message)
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Command Failed')
                    ->body('The command completed with errors')
                    ->warning()
                    ->send();
            }

        } catch (\Exception $e) {
            $this->commandOutput .= "\nError: " . $e->getMessage();

            Notification::make()
                ->title('Error')
                ->body('An error occurred while executing the command: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function executeTaskNotifications(array $data): void
    {
        try {
            $type = $data['type'] ?? 'all';
            $testMode = $data['test_mode'] ?? true;
            $factoryId = $data['factory_id'] ?? Auth::user()->factory_id;
            $userId = $data['user_id'] ?? null;

            $this->commandOutput = "Executing: notifications:send-tasks\n";
            $this->commandOutput .= "Parameters: --type={$type}";

            if ($testMode) {
                $this->commandOutput .= " --test";
            }

            if (!empty($factoryId)) {
                $this->commandOutput .= " --factory={$factoryId}";
            }

            if (!empty($userId)) {
                $this->commandOutput .= " --user={$userId}";
            }

            $this->commandOutput .= "\n\n";

            $options = ['--type' => $type];
            
            if ($testMode) {
                $options['--test'] = true;
            }
            
            if (!empty($factoryId)) {
                $options['--factory'] = $factoryId;
            }
            
            if (!empty($userId)) {
                $options['--user'] = $userId;
            }

            $exitCode = Artisan::call('notifications:send-tasks', $options);
            $output = Artisan::output();

            $this->commandOutput .= $output;

            if ($exitCode === 0) {
                $message = $testMode 
                    ? 'Task notifications processed successfully (Test Mode - No emails sent)' 
                    : 'Task notifications sent successfully';
                    
                Notification::make()
                    ->title('Success')
                    ->body($message)
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Command Failed')
                    ->body('The command completed with errors')
                    ->warning()
                    ->send();
            }

        } catch (\Exception $e) {
            $this->commandOutput .= "\nError: " . $e->getMessage();

            Notification::make()
                ->title('Error')
                ->body('An error occurred while executing the command: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function clearOutput(): void
    {
        $this->commandOutput = '';

        Notification::make()
            ->title('Output Cleared')
            ->body('Command output has been cleared')
            ->info()
            ->send();
    }
}
