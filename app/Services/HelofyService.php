<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HelofyService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $apiSecret;
    protected string $wabaId;

    public function __construct()
    {
        $this->baseUrl = config('services.helofy.base_url', 'https://api.hellofy.ai');
        $this->apiKey = config('services.helofy.api_key');
        $this->apiSecret = config('services.helofy.api_secret');
        $this->wabaId = config('services.helofy.waba_id');
    }

    public function sendTemplateMessage(string $phoneNumber, string $recipientName, array $templateParams = []): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => 'whatsapp_channel_setup_complete',
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => array_merge([
                                    ['type' => 'text', 'text' => $recipientName],
                                    ['type' => 'text', 'text' => 'Megamorph Marketing Pvt Ltd\'s'],
                                    ['type' => 'text', 'text' => 'Megamorph'],
                                ], $templateParams)
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('WhatsApp template message sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send WhatsApp template message via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending WhatsApp template message via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber
            ]);
            return false;
        }
    }

    public function sendCustomTemplateMessage(string $phoneNumber, string $recipientName, string $templateName, array $bodyParameters = []): bool
    {


        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => $templateName,
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => $bodyParameters
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('WhatsApp custom template message sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'template_name' => $templateName,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send WhatsApp custom template message via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber,
                'template_name' => $templateName
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending WhatsApp custom template message via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
                'template_name' => $templateName
            ]);
            return false;
        }
    }

    public function sendTaskAssignmentNotification(string $phoneNumber, string $recipientName, string $taskName, string $taskDescription, string $dueDate): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => 'task_assignment_notification',
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $recipientName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $taskName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $taskDescription
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $dueDate
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('Task assignment WhatsApp notification sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'task_name' => $taskName,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send task assignment WhatsApp notification via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending task assignment WhatsApp notification via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;
        }
    }

    protected function formatPhoneNumber(string $phoneNumber): string
    {
        // Remove any non-digit characters and ensure proper format
        $cleaned = preg_replace('/[^0-9]/', '', $phoneNumber);

        // Add country code if missing (assuming Indian numbers for now)
        if (strlen($cleaned) === 10) {
            $cleaned = '91' . $cleaned;
        }

        return '+' . $cleaned;
    }

    public function sendTaskReminderNotification(string $phoneNumber, string $recipientName, string $taskName, string $taskDescription, string $dueDate, int $daysUntilDue = 1): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => 'task_reminder_notification',
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $recipientName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $taskName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $taskDescription
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $dueDate
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => (string)$daysUntilDue
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('Task reminder WhatsApp notification sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'task_name' => $taskName,
                    'due_date' => $dueDate,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send task reminder WhatsApp notification via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending task reminder WhatsApp notification via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;
        }
    }

    public function sendTaskOverdueNotification(string $phoneNumber, string $recipientName, string $taskName, string $dueDate, int $daysOverdue): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => 'task_overdue_notification',
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $recipientName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $taskName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => $dueDate
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => (string)$daysOverdue
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('Task overdue WhatsApp notification sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'task_name' => $taskName,
                    'days_overdue' => $daysOverdue,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send task overdue WhatsApp notification via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending task overdue WhatsApp notification via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber,
                'task_name' => $taskName
            ]);
            return false;
        }
    }

    public function sendWeeklyTaskSummaryNotification(string $phoneNumber, string $recipientName, int $totalTasks, int $completedTasks, int $pendingTasks): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            Log::warning('Helofy API credentials not configured');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . "/api/v1/integration-service/template/message/{$this->wabaId}", [
                'recipient' => [
                    'name' => $recipientName,
                    'to' => $this->formatPhoneNumber($phoneNumber),
                ],
                'whatsapp' => [
                    'type' => 'template',
                    'template' => [
                        'name' => 'weekly_task_summary_notification',
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    [
                                        'type' => 'text',
                                        'text' => $recipientName
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => (string)$totalTasks
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => (string)$completedTasks
                                    ],
                                    [
                                        'type' => 'text',
                                        'text' => (string)$pendingTasks
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

            if ($response->successful()) {
                Log::info('Weekly task summary WhatsApp notification sent successfully via Helofy', [
                    'phone_number' => $phoneNumber,
                    'recipient_name' => $recipientName,
                    'total_tasks' => $totalTasks,
                    'completed_tasks' => $completedTasks,
                    'pending_tasks' => $pendingTasks,
                    'response' => $response->json()
                ]);
                return true;
            }

            Log::error('Failed to send weekly task summary WhatsApp notification via Helofy', [
                'status' => $response->status(),
                'response' => $response->body(),
                'phone_number' => $phoneNumber
            ]);
            return false;

        } catch (\Exception $e) {
            Log::error('Exception sending weekly task summary WhatsApp notification via Helofy', [
                'error' => $e->getMessage(),
                'phone_number' => $phoneNumber
            ]);
            return false;
        }
    }

    public function testConnection(): bool
    {
        if (!$this->apiKey || !$this->apiSecret || !$this->wabaId) {
            return false;
        }

        try {
            // Test with a simple template message to a test number (you should replace with actual test)
            $testResponse = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'x-api-secret' => $this->apiSecret,
                'Content-Type' => 'application/json',
            ])->get($this->baseUrl . '/api/v1/integration-service/status');

            return $testResponse->successful();
        } catch (\Exception $e) {
            Log::error('Helofy connection test failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

}
