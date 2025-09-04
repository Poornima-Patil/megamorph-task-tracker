<?php

namespace App\Filament\Resources\TaskOccurrenceResource\Actions;

use App\Models\TaskOccurrence;
use App\Services\HelofyService;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class SendWhatsAppAction
{
    public static function make(): Action
    {
        return Action::make('sendWhatsApp')
            ->label('Send WhatsApp (Trial)')
            ->icon('heroicon-o-chat-bubble-left-right')
            ->color('success')
            ->form([
                TextInput::make('phone_number')
                    ->label('WhatsApp Number')
                    ->placeholder('+919876543210')
                    ->required()
                    ->helperText('Include country code (e.g., +91 for India)')
                    ->default(fn (TaskOccurrence $record) => 
                        $record->assignee && $record->assignee->contact_number 
                            ? $record->assignee->contact_number 
                            : null
                    ),
            ])
            ->action(function (array $data, TaskOccurrence $record) {
                $helofyService = app(HelofyService::class);
                
                $taskData = [
                    'name' => $record->taskTemplate->name,
                    'description' => $record->taskTemplate->description ?? 'No description provided',
                    'due_date' => $record->due_date->format('F j, Y g:i A'),
                    'assignee' => $record->assignee->name ?? 'Unassigned',
                ];

                $success = $helofyService->sendTaskAssignmentNotification(
                    $data['phone_number'],
                    $taskData['assignee'],
                    $taskData['name'],
                    $taskData['description'],
                    $taskData['due_date']
                );

                if ($success) {
                    Notification::make()
                        ->title('WhatsApp message sent successfully!')
                        ->body("Task notification sent to {$data['phone_number']}")
                        ->success()
                        ->send();
                } else {
                    Notification::make()
                        ->title('Failed to send WhatsApp message')
                        ->body('Please check the Helofy configuration and try again.')
                        ->danger()
                        ->send();
                }
            })
            ->requiresConfirmation()
            ->modalHeading('Send WhatsApp Notification')
            ->modalDescription('This is a trial feature to test Helofy integration.')
            ->modalSubmitActionLabel('Send Message');
    }
}