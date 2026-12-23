<?php

use Laravel\Fortify\Features;

return [
    'guard' => 'web',
    'username' => 'email',
    'home' => '/dashboard',
    'features' => [Features::twoFactorAuthentication(['confirm' => true])],
];
