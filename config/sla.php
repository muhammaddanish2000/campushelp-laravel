<?php

return [

    /*
    |--------------------------------------------------------------------------
    | CampusHelp SLA Configuration
    |--------------------------------------------------------------------------
    |
    | Centralised service level agreement settings for the university
    | ICT service desk management system.
    |
    | All response and resolution durations are expressed in minutes.
    |
    */

    'enabled' => env('SLA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Display Timezone
    |--------------------------------------------------------------------------
    */

    'timezone' => env('SLA_TIMEZONE', 'Asia/Kuala_Lumpur'),

    /*
    |--------------------------------------------------------------------------
    | Ticket Priority Policies
    |--------------------------------------------------------------------------
    |
    | first_response_minutes:
    | Maximum duration before the first public staff response.
    |
    | resolution_minutes:
    | Maximum duration allowed for ticket resolution.
    |
    | warning_percentage:
    | Percentage of allocated time consumed before a warning is displayed.
    |
    */

    'priorities' => [

        'critical' => [
            'label' => 'Critical',
            'first_response_minutes' => 15,
            'resolution_minutes' => 240,
            'warning_percentage' => 75,
            'colour' => '#DC2626',
        ],

        'high' => [
            'label' => 'High',
            'first_response_minutes' => 60,
            'resolution_minutes' => 1440,
            'warning_percentage' => 75,
            'colour' => '#EA580C',
        ],

        'medium' => [
            'label' => 'Medium',
            'first_response_minutes' => 240,
            'resolution_minutes' => 2880,
            'warning_percentage' => 75,
            'colour' => '#CA8A04',
        ],

        'low' => [
            'label' => 'Low',
            'first_response_minutes' => 480,
            'resolution_minutes' => 5760,
            'warning_percentage' => 75,
            'colour' => '#16A34A',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | SLA Monitoring
    |--------------------------------------------------------------------------
    */

    'monitoring' => [

        'enabled' => env('SLA_MONITORING_ENABLED', true),

        'interval_minutes' => 5,

        'chunk_size' => 100,

        'track_first_response' => true,

        'track_resolution' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Automatic Escalation
    |--------------------------------------------------------------------------
    |
    | Escalation delays are measured from the resolution deadline.
    |
    */

    'escalation' => [

        'enabled' => env('SLA_ESCALATION_ENABLED', true),

        'levels' => [

            1 => [
                'name' => 'Initial Escalation',
                'delay_minutes' => 0,
                'notify_assigned_officer' => true,
                'notify_admin' => false,
            ],

            2 => [
                'name' => 'Administrative Escalation',
                'delay_minutes' => 60,
                'notify_assigned_officer' => true,
                'notify_admin' => true,
            ],

            3 => [
                'name' => 'Critical Escalation',
                'delay_minutes' => 240,
                'notify_assigned_officer' => true,
                'notify_admin' => true,
            ],

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Status Behaviour
    |--------------------------------------------------------------------------
    */

    'statuses' => [

        'monitored' => [
            'new',
            'in_progress',
            'pending',
            'reopened',
        ],

        'completed' => [
            'resolved',
            'closed',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | SLA Calculation Behaviour
    |--------------------------------------------------------------------------
    |
    | Business priorities use ISO weekdays and local service hours.
    |
    */

    'calculation' => [

        'mode' => 'mixed',
        'business_priorities' => ['medium', 'low'],
        'weekdays' => [1, 2, 3, 4, 5],
        'opens' => '08:00',
        'closes' => '17:00',

        'pause_on_pending' => false,

        'reset_on_reopen' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | SLA Display Indicators
    |--------------------------------------------------------------------------
    */

    'indicators' => [

        'on_track' => [
            'label' => 'On Track',
            'colour' => '#15803D',
            'background' => '#DCFCE7',
        ],

        'warning' => [
            'label' => 'Approaching Deadline',
            'colour' => '#B45309',
            'background' => '#FEF3C7',
        ],

        'overdue' => [
            'label' => 'SLA Breached',
            'colour' => '#B91C1C',
            'background' => '#FEE2E2',
        ],

        'completed' => [
            'label' => 'Completed',
            'colour' => '#1D4ED8',
            'background' => '#DBEAFE',
        ],

    ],

];
