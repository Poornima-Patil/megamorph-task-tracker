<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Form Section -->
        <div class="bg-white rounded-lg shadow p-6">
            {{ $this->form }}
        </div>

        @if(!empty($this->department_summary))
            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="text-sm font-medium text-blue-600">Department</div>
                    <div class="text-2xl font-bold text-blue-900">{{ $this->department_summary['department_name'] }}</div>
                    <div class="text-sm text-blue-600">{{ $this->department_summary['month_year'] }}</div>
                </div>

                <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                    <div class="text-sm font-medium text-green-600">Employee Coverage</div>
                    <div class="text-2xl font-bold text-green-900">{{ $this->department_summary['coverage_percentage'] }}%</div>
                    <div class="text-sm text-green-600">{{ $this->department_summary['rated_employees'] }}/{{ $this->department_summary['total_employees'] }} employees</div>
                </div>

                <div class="bg-purple-50 border border-purple-200 rounded-lg p-4">
                    <div class="text-sm font-medium text-purple-600">Overall Score</div>
                    <div class="text-2xl font-bold text-purple-900">{{ $this->department_summary['overall_score'] }}</div>
                    <div class="text-sm text-purple-600">Department Average</div>
                </div>

                <div class="bg-orange-50 border border-orange-200 rounded-lg p-4">
                    <div class="text-sm font-medium text-orange-600">Total Ratings</div>
                    <div class="text-2xl font-bold text-orange-900">{{ $this->department_summary['total_ratings'] }}</div>
                    <div class="text-sm text-orange-600">{{ $this->department_summary['total_kpis'] }} KPIs</div>
                </div>
            </div>

            <!-- KPI Summary -->
            <div class="bg-white rounded-lg shadow">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">KPI Performance Summary</h3>
                </div>
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">KPI Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Designation</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Weightage</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Avg Rating</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rated Count</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Performance</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($this->department_summary['kpi_summary'] as $kpi)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        {{ Str::limit($kpi['kpi_name'], 50) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $kpi['designation'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $kpi['weightage'] }}%
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ $kpi['avg_rating'] }}/100
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $kpi['rated_count'] }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full
                                            @if($kpi['performance_level'] == 'Excellent') bg-green-100 text-green-800
                                            @elseif($kpi['performance_level'] == 'Good') bg-blue-100 text-blue-800
                                            @elseif($kpi['performance_level'] == 'Average') bg-yellow-100 text-yellow-800
                                            @elseif($kpi['performance_level'] == 'Below Average') bg-orange-100 text-orange-800
                                            @else bg-red-100 text-red-800 @endif">
                                            {{ $kpi['performance_level'] }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Performance Analysis -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Performers -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Top Performers</h3>
                    </div>
                    <div class="p-6">
                        @if(!empty($this->department_summary['top_performers']))
                            <div class="space-y-3">
                                @foreach($this->department_summary['top_performers'] as $performer)
                                <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                                    <div>
                                        <div class="font-medium text-gray-900">{{ $performer['name'] }}</div>
                                        <div class="text-sm text-gray-500">{{ $performer['designation'] }} • {{ $performer['kpi_count'] }} KPIs</div>
                                    </div>
                                    <div class="text-lg font-bold text-green-600">{{ $performer['score'] }}%</div>
                                </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-gray-500 text-sm">No performance data available</p>
                        @endif
                    </div>
                </div>

                <!-- Performance Distribution -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Performance Distribution</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-3">
                            @foreach($this->department_summary['performance_distribution'] as $level => $count)
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">{{ $level }}</span>
                                <span class="font-medium text-gray-900">{{ $count }} employees</span>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-gray-50 rounded-lg p-8 text-center">
                <div class="text-gray-500">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">No Data Available</h3>
                    <p class="mt-1 text-sm text-gray-500">Select a department and month to view audit dashboard.</p>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
