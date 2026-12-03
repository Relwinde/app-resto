<?php

use Laravel\Fortify\Features;

return [

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    |
    | Fortify 1.44+ enables passkeys by default. They are left out here so the
    | exposed routes stay the same as before the Laravel 13 upgrade. The other
    | options keep Fortify's defaults (this file is merged with them).
    |
    */

    'features' => [
        Features::registration(),
        Features::resetPasswords(),
        Features::emailVerification(),
        Features::updateProfileInformation(),
        Features::updatePasswords(),
        Features::twoFactorAuthentication(),
    ],

];
