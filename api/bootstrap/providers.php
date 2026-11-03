<?php

use App\Providers\AppServiceProvider;
use App\Providers\ChatServiceProvider;
use App\Providers\PaymentsServiceProvider;

return [

    ChatServiceProvider::class,
    AppServiceProvider::class,
    PaymentsServiceProvider::class,
];
