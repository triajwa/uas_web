<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Delay & ETA Rules (Configurable per Group Scenario)
    |--------------------------------------------------------------------------
    */
    'delay_threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 12),

    'severity_thresholds' => [
        'low_max_hours' => 6,
        'medium_max_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Shipment Lifecycle Statuses & Allowed Transitions
    |--------------------------------------------------------------------------
    */
    'statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
        'CANCELLED',
    ],

    'terminal_statuses' => [
        'DELIVERED',
        'CANCELLED',
    ],

    'status_transitions' => [
        'CREATED' => ['BOOKED', 'CANCELLED'],
        'BOOKED' => ['PICKED_UP', 'CANCELLED'],
        'PICKED_UP' => ['IN_TRANSIT', 'DELIVERED'],
        'IN_TRANSIT' => ['IN_TRANSIT', 'DELIVERED'],
        'DELIVERED' => [],
        'CANCELLED' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Exception Types, Severities & Workflow Statuses
    |--------------------------------------------------------------------------
    */
    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_severities' => [
        'LOW',
        'MEDIUM',
        'HIGH',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],
];
