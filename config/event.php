<?php

/**
 * Events, their details and the message settings are managed by admins in the dashboard.
 * EVENT_NAME / EVENT_VENUE are only used once, to name the event that older registrations are moved into.
 */
return [
    'name' => env('EVENT_NAME'),
    'venue' => env('EVENT_VENUE'),

    // Ghana's 16 regions, offered on the registration form.
    'regions' => [
        'Ahafo', 'Ashanti', 'Bono', 'Bono East', 'Central', 'Eastern', 'Greater Accra', 'North East',
        'Northern', 'Oti', 'Savannah', 'Upper East', 'Upper West', 'Volta', 'Western', 'Western North',
    ],
];
