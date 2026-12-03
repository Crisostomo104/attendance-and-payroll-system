<?php

use App\Providers\AppServiceProvider;
use Laravel\Fortify\FortifyServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    PermissionServiceProvider::class,
];
