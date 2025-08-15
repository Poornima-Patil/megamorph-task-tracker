<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        @if(!empty($this->audit_data))
            <div class="grid gap-6">
                @foreach($this->audit_data as $userData)
                    <div class="bg-white rounded-lg shadow border p-4 lg:p-6">
                        <!-- Header Section - Responsive -->
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4 space-y-2 sm:space-y-0">
                            <div class="flex-1">
                                <h3 class="text-lg font-semibold text-gray-900">{{ $userData['user']['first_name'] }} {{ $userData['user']['last_name'] }}</h3>
                                <p class="text-sm text-gray-600 mt-1">
                                    @if($userData['user']['department'])
                                        <span class="inline-block">{{ $userData['user']['department']['name'] }}</span>
                                    @endif
                                    @if($userData['user']['designation'])
                                        <span class="inline-block sm:ml-2 block sm:inline">
                                            @if($userData['user']['department']) | @endif
                                            {{ $userData['user']['designation']['name'] }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                            <div class="text-left sm:text-right">
                                <div class="text-2xl font-bold
                                    @if($userData['overall_score'] >= 80) text-green-600
                                    @elseif($userData['overall_score'] >= 60) text-yellow-600
                                    @else text-red-600
                                    @endif">
                                    {{ $userData['overall_score'] }}%
                                </div>
                                <div class="text-sm text-gray-500">Overall Score</div>
                            </div>
                        </div>

                        <!-- Info Section - Responsive -->
                        <div class="mb-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:space-x-4 space-y-1 sm:space-y-0 text-sm text-gray-600">
                                <span>Total KPIs: {{ $userData['total_kpis'] }}</span>
                                <span class="hidden sm:inline">•</span>
                                <span>Month:
                                    @php
                                        try {
                                            $displayMonth = $this->selected_month ? \Carbon\Carbon::createFromFormat('Y-m', substr($this->selected_month, 0, 7))->format('F Y') : 'Current Month';
                                        } catch (\Exception $e) {
                                            $displayMonth = 'Current Month';
                                        }
                                    @endphp
                                    {{ $displayMonth }}
                                </span>
                            </div>
                        </div>

                        <!-- Mobile Card View (Hidden on desktop) -->
                        <div class="block lg:hidden space-y-3">
                            @foreach($userData['kpis'] as $kpi)
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <div class="flex justify-between items-start mb-2">
                                        <h4 class="font-medium text-gray-900 text-sm">{{ $kpi['kpi_name'] }}</h4>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            @if($kpi['rating'] >= 80) bg-green-100 text-green-800
                                            @elseif($kpi['rating'] >= 60) bg-yellow-100 text-yellow-800
                                            @else bg-red-100 text-red-800
                                            @endif">
                                            {{ $kpi['rating'] }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4 text-sm">
                                        <div>
                                            <span class="text-gray-500">Weightage:</span>
                                            <span class="ml-1 text-gray-900">{{ $kpi['weightage'] }}%</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-500">Score:</span>
                                            <span class="ml-1 text-gray-900">{{ round($kpi['weighted_score'], 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Desktop Table View (Hidden on mobile) -->
                        <div class="hidden lg:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">KPI</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weightage</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rating</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weighted Score</th>
                                </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($userData['kpis'] as $kpi)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $kpi['kpi_name'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ $kpi['weightage'] }}%</td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                @if($kpi['rating'] >= 80) bg-green-100 text-green-800
                                                @elseif($kpi['rating'] >= 60) bg-yellow-100 text-yellow-800
                                                @else bg-red-100 text-red-800
                                                @endif">
                                                {{ $kpi['rating'] }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">{{ round($kpi['weighted_score'], 2) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tablet View (Medium screens) -->
                        <div class="hidden md:block lg:hidden">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">KPI</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Weight</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rating</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Score</th>
                                    </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($userData['kpis'] as $kpi)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-4 text-sm font-medium text-gray-900">
                                                <div class="truncate max-w-xs" title="{{ $kpi['kpi_name'] }}">
                                                    {{ $kpi['kpi_name'] }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-4 text-sm text-gray-900">{{ $kpi['weightage'] }}%</td>
                                            <td class="px-4 py-4 text-sm text-gray-900">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                                    @if($kpi['rating'] >= 80) bg-green-100 text-green-800
                                                    @elseif($kpi['rating'] >= 60) bg-yellow-100 text-yellow-800
                                                    @else bg-red-100 text-red-800
                                                    @endif">
                                                    {{ $kpi['rating'] }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-4 text-sm text-gray-900">{{ round($kpi['weighted_score'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif($this->selected_user_id && $this->selected_month)
            <div class="text-center py-8">
                <div class="w-16 h-16 mx-auto text-gray-400 mb-4">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No audit data found</h3>
                <p class="text-sm text-gray-500">
                    No ratings found for the selected user and month.
                </p>
            </div>
        @else
            <div class="text-center py-8">
                <div class="w-16 h-16 mx-auto text-gray-400 mb-4">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Select filters to view data</h3>
                <p class="text-sm text-gray-500">
                    Please select a user and month to view audit ratings.
                </p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
