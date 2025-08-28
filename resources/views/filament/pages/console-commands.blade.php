<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Command Output Section -->
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-code-bracket class="w-5 h-5" />
                    Command Output
                </div>
            </x-slot>

            <x-slot name="headerEnd">
                @if($commandOutput)
                    <x-filament::button
                        wire:click="clearOutput"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-trash"
                    >
                        Clear
                    </x-filament::button>
                @endif
            </x-slot>

            <div class="relative">
                @if($commandOutput)
                    <pre class="bg-gray-950 text-green-400 p-4 rounded-lg text-sm overflow-x-auto whitespace-pre-wrap font-mono max-h-96 overflow-y-auto">{{ $commandOutput }}</pre>
                @else
                    <div class="text-center py-12 text-gray-500">
                        <x-heroicon-o-command-line class="w-12 h-12 mx-auto mb-4 opacity-50" />
                        <p>Command output will appear here</p>
                        <p class="text-sm">Use the actions above to execute console commands</p>
                    </div>
                @endif
            </div>
        </x-filament::section>

        <!-- Command Information -->
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-information-circle class="w-5 h-5" />
                    Available Commands
                </div>
            </x-slot>

            <div class="grid md:grid-cols-2 gap-6">
                <!-- Generate Task Occurrences Info -->
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <x-heroicon-o-calendar class="w-5 h-5 text-primary-500" />                        <h3 class="font-semibold">Generate Task Occurrences</h3>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                        Generate task occurrences from templates for the specified number of days ahead.
                    </p>
                    <div class="text-xs font-mono bg-gray-100 dark:bg-gray-800 p-2 rounded">
                        php artisan tasks:generate-occurrences --days=7 --factory=123
                    </div>
                </div>

                <!-- Mark Delayed Tasks Info -->
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-warning-500" />
                        <h3 class="font-semibold">Mark Delayed Tasks</h3>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
                        Mark task occurrences as delayed if they are past due date + acceptable delay days.
                    </p>
                    <div class="text-xs font-mono bg-gray-100 dark:bg-gray-800 p-2 rounded">
                        php artisan tasks:mark-delayed --dry-run --factory=123
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
