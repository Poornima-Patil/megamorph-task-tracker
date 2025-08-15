<?php

namespace App\Providers\database\seeders;

use App\Models\TaskFrequency;
use Illuminate\Database\Seeder;

class TaskFrequencySeeder extends Seeder
{
    public function run(): void
    {
        $frequencies = [
            [
                'name' => '1st of every month',
                'type' => 'monthly_day',
                'value' => '1',
                'description' => 'Task occurs on the 1st day of every month'
            ],
            [
                'name' => '2nd of every month',
                'type' => 'monthly_day',
                'value' => '2',
                'description' => 'Task occurs on the 2nd day of every month'
            ],
            [
                'name' => '3rd of every month',
                'type' => 'monthly_day',
                'value' => '3',
                'description' => 'Task occurs on the 3rd day of every month'
            ],
            [
                'name' => '4th of every month',
                'type' => 'monthly_day',
                'value' => '4',
                'description' => 'Task occurs on the 4th day of every month'
            ],
            [
                'name' => '5th of every month',
                'type' => 'monthly_day',
                'value' => '5',
                'description' => 'Task occurs on the 5th day of every month'
            ],
            [
                'name' => '6th of every month',
                'type' => 'monthly_day',
                'value' => '6',
                'description' => 'Task occurs on the 6th day of every month'
            ],
            [
                'name' => '8th of every month',
                'type' => 'monthly_day',
                'value' => '8',
                'description' => 'Task occurs on the 8th day of every month'
            ],
            [
                'name' => '26th of every month',
                'type' => 'monthly_day',
                'value' => '26',
                'description' => 'Task occurs on the 26th day of every month'
            ],
            [
                'name' => '30th of every month',
                'type' => 'monthly_day',
                'value' => '30',
                'description' => 'Task occurs on the 30th day of every month'
            ],
            [
                'name' => 'Last day of every month',
                'type' => 'monthly_day',
                'value' => 'last',
                'description' => 'Task occurs on the last day of every month'
            ],
            [
                'name' => '2nd week of every month',
                'type' => 'monthly_week',
                'value' => '2',
                'description' => 'Task occurs during the 2nd week of every month'
            ],
            [
                'name' => 'Quarterly once',
                'type' => 'quarterly',
                'value' => '[1,4,7,10]',
                'description' => 'Task occurs once every quarter (Jan, Apr, Jul, Oct)'
            ],
            [
                'name' => 'Monthly once (flexible)',
                'type' => 'monthly_once',
                'value' => 'any',
                'description' => 'Task occurs once per month on any day'
            ],
        ];

        foreach ($frequencies as $frequency) {
            TaskFrequency::firstOrCreate(
                ['name' => $frequency['name']],
                $frequency
            );
        }
    }
}
