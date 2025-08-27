{{-- filepath: /Users/poornimapatil/Herd/recurring-tasks-tracker/resources/views/emails/monthly-kpi-report.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly KPI Report</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            margin: 0; 
            padding: 0; 
            background-color: #f8f9fa;
        }
        .container { 
            max-width: 700px; 
            margin: 0 auto; 
            padding: 20px; 
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px; 
            border-radius: 10px 10px 0 0; 
            text-align: center;
            margin: -20px -20px 20px -20px;
        }
        .content { 
            padding: 20px 0; 
        }
        .kpi-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .stat-card { 
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 20px; 
            border-radius: 8px; 
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-card h3 { 
            margin: 0 0 10px 0; 
            font-size: 2em; 
            font-weight: bold; 
        }
        .stat-card p { 
            margin: 0; 
            font-size: 0.9em; 
            opacity: 0.9;
        }
        .kpi-details {
            margin: 30px 0;
        }
        .kpi-item { 
            background-color: #f8f9fa; 
            padding: 15px; 
            margin: 15px 0; 
            border-radius: 8px; 
            border-left: 4px solid #007bff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .kpi-excellent { border-left-color: #28a745; background-color: #d4f6d4; }
        .kpi-good { border-left-color: #17a2b8; background-color: #d1ecf1; }
        .kpi-average { border-left-color: #ffc107; background-color: #fff3cd; }
        .kpi-poor { border-left-color: #dc3545; background-color: #f8d7da; }
        
        .rating-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.8em;
        }
        .rating-excellent { background-color: #28a745; color: white; }
        .rating-good { background-color: #17a2b8; color: white; }
        .rating-average { background-color: #ffc107; color: #212529; }
        .rating-poor { background-color: #dc3545; color: white; }
        
        .footer { 
            color: #6c757d; 
            font-size: 12px; 
            text-align: center; 
            margin-top: 40px; 
            border-top: 2px solid #dee2e6;
            padding-top: 20px;
        }
        .performance-meter {
            background-color: #e9ecef;
            height: 20px;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        .performance-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Monthly KPI Report</h1>
            <h2>{{ $monthYear }}</h2>
            <p>Performance Summary for {{ $user->first_name }} {{ $user->last_name }}</p>
            @if($user->factory)
                <p>{{ $user->factory->name }}</p>
            @endif
        </div>
        
        <div class="content">
            <p>Hello <strong>{{ $user->first_name }} {{ $user->last_name }}</strong>,</p>
            
            <p>Here's your comprehensive KPI performance report for <strong>{{ $monthYear }}</strong>:</p>
            
            <!-- Performance Summary -->
            <div class="kpi-summary">
                <div class="stat-card">
                    <h3>{{ number_format($averageRating, 1) }}/5</h3>
                    <p>Average Rating</p>
                </div>
                <div class="stat-card">
                    <h3>{{ $totalKPIs }}</h3>
                    <p>Total KPIs</p>
                </div>
                <div class="stat-card">
                    <h3>{{ number_format($highestRating, 1) }}</h3>
                    <p>Highest Score</p>
                </div>
                <div class="stat-card">
                    <h3>{{ number_format($lowestRating, 1) }}</h3>
                    <p>Lowest Score</p>
                </div>
            </div>

            <!-- Overall Performance Meter -->
            <div style="margin: 30px 0;">
                <h3>Overall Performance</h3>
                <div class="performance-meter">
                    @php
                        $percentage = ($averageRating / 5) * 100;
                        $color = $averageRating >= 4.5 ? '#28a745' : 
                                ($averageRating >= 3.5 ? '#17a2b8' : 
                                ($averageRating >= 2.5 ? '#ffc107' : '#dc3545'));
                    @endphp
                    <div class="performance-fill" style="width: {{ $percentage }}%; background-color: {{ $color }};"></div>
                </div>
                <p style="text-align: center; margin-top: 10px;">
                    <strong>{{ number_format($percentage, 1) }}% Performance Score</strong>
                </p>
            </div>
            
            <!-- Detailed KPI Breakdown -->
            <div class="kpi-details">
                <h3>📋 Detailed KPI Breakdown</h3>
                
                @foreach($kpisByCategory as $kpiName => $ratings)
                    @php
                        $avgRating = $ratings->avg('rating');
                        $kpiClass = $avgRating >= 4.5 ? 'kpi-excellent' : 
                                   ($avgRating >= 3.5 ? 'kpi-good' : 
                                   ($avgRating >= 2.5 ? 'kpi-average' : 'kpi-poor'));
                        $ratingClass = $avgRating >= 4.5 ? 'rating-excellent' : 
                                      ($avgRating >= 3.5 ? 'rating-good' : 
                                      ($avgRating >= 2.5 ? 'rating-average' : 'rating-poor'));
                    @endphp
                    
                    <div class="kpi-item {{ $kpiClass }}">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h4 style="margin: 0;">{{ $kpiName }}</h4>
                            <span class="rating-badge {{ $ratingClass }}">
                                {{ number_format($avgRating, 1) }}/5
                            </span>
                        </div>
                        
                        @if($ratings->count() > 1)
                            <p><strong>Multiple Ratings:</strong> {{ $ratings->count() }} assessments</p>
                            <p><strong>Range:</strong> {{ $ratings->min('rating') }} - {{ $ratings->max('rating') }}</p>
                        @endif
                        
                        @foreach($ratings as $rating)
                            <div style="margin: 10px 0; padding: 10px; background-color: rgba(255,255,255,0.7); border-radius: 5px;">
                                <p><strong>Rating:</strong> {{ $rating->rating }}/5</p>
                                @if($rating->comments)
                                    <p><strong>Comments:</strong> {{ $rating->comments }}</p>
                                @endif
                                <p><small><strong>Date:</strong> {{ $rating->created_at->format('F j, Y g:i A') }}</small></p>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <!-- Performance Insights -->
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; margin: 30px 0;">
                <h3 style="margin-top: 0;">🎯 Performance Insights</h3>
                
                @if($averageRating >= 4.5)
                    <p>🌟 <strong>Excellent Performance!</strong> You're exceeding expectations across all KPIs. Keep up the outstanding work!</p>
                @elseif($averageRating >= 3.5)
                    <p>👍 <strong>Good Performance!</strong> You're meeting expectations well. Focus on your lower-rated areas for even better results.</p>
                @elseif($averageRating >= 2.5)
                    <p>📈 <strong>Room for Improvement.</strong> Consider discussing with your supervisor about areas where you can enhance your performance.</p>
                @else
                    <p>🚀 <strong>Focus on Growth.</strong> This is an opportunity to develop your skills. Schedule a meeting with your supervisor for guidance.</p>
                @endif
                
                @php
                    $topKPI = $kpisByCategory->map(function($ratings, $name) {
                        return ['name' => $name, 'rating' => $ratings->avg('rating')];
                    })->sortByDesc('rating')->first();
                    
                    $bottomKPI = $kpisByCategory->map(function($ratings, $name) {
                        return ['name' => $name, 'rating' => $ratings->avg('rating')];
                    })->sortBy('rating')->first();
                @endphp
                
                @if($topKPI && $bottomKPI && $topKPI['name'] !== $bottomKPI['name'])
                    <p><strong>Top Strength:</strong> {{ $topKPI['name'] }} ({{ number_format($topKPI['rating'], 1) }}/5)</p>
                    <p><strong>Focus Area:</strong> {{ $bottomKPI['name'] }} ({{ number_format($bottomKPI['rating'], 1) }}/5)</p>
                @endif
            </div>
            
            <p style="text-align: center; margin-top: 30px;">
                <strong>Keep striving for excellence! Your efforts make a difference.</strong>
            </p>
        </div>
        
        <div class="footer">
            <p>This is your automated monthly KPI report from the Performance Management System.</p>
            <p>Report generated on {{ now()->format('F j, Y g:i A') }}</p>
            @if($user->factory)
                <p>{{ $user->factory->name }} | {{ $user->designation->name ?? 'Employee' }}</p>
            @endif
        </div>
    </div>
</body>
</html>