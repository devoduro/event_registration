<?php

/** The event people register for. Edit these in .env. */
return [
    'name' => env('EVENT_NAME', 'Our Event'),
    'date' => env('EVENT_DATE'),   // free text, e.g. "Saturday, 20 March 2027, 9:00am"
    'venue' => env('EVENT_VENUE'),

    // Ghana's 16 regions, offered on the registration form.
    'regions' => [
        'Ahafo',
        'Ashanti',
        'Bono',
        'Bono East',
        'Central',
        'Eastern',
        'Greater Accra',
        'North East',
        'Northern',
        'Oti',
        'Savannah',
        'Upper East',
        'Upper West',
        'Volta',
        'Western',
        'Western North',
    ],
];
