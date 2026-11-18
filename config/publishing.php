<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Publication timezone
    |--------------------------------------------------------------------------
    |
    | Administrators choose scheduled publication times in this timezone. The
    | value is converted to the application timezone (UTC) before it is stored
    | and converted back when it is displayed in the admin panel, so a schedule
    | never drifts by the offset. Set PUBLISHING_TIMEZONE to change it.
    |
    */

    'timezone' => env('PUBLISHING_TIMEZONE', 'Asia/Dhaka'),

];
