<?php

use App\Controller\Auth;
use App\Controller\Api\Users;
use App\Controller\Api\Devices;
use App\Middleware\AuthMiddleware;

return function (Mix\Vega\Engine $vega) {
    $vega->handle('/api/assets', [new \App\Controller\Api\Assets(), 'index'])->methods('GET');
    $vega->handle('/api/assets', [new \App\Controller\Api\Assets(), 'store'])->methods('POST');
    $vega->handle('/api/assets/{id}', [new \App\Controller\Api\Assets(), 'update'])->methods('PUT');
    $vega->handle('/api/assets/{id}', [new \App\Controller\Api\Assets(), 'delete'])->methods('DELETE');

    $vega->handle('/auth', [new Auth(), 'index'])->methods('GET');

    $vega->handle('/api/categories', [new \App\Controller\Api\Categories(), 'index'])->methods('GET');
    $vega->handle('/api/categories', [new \App\Controller\Api\Categories(), 'store'])->methods('POST');
    $vega->handle('/api/categories/{id}', [new \App\Controller\Api\Categories(), 'update'])->methods('PUT');
    $vega->handle('/api/categories/{id}', [new \App\Controller\Api\Categories(), 'delete'])->methods('DELETE');

    $vega->handle('/api/companies', [new \App\Controller\Api\Companies(), 'index'])->methods('GET');
    $vega->handle('/api/companies', [new \App\Controller\Api\Companies(), 'store'])->methods('POST');
    $vega->handle('/api/companies/{id}', [new \App\Controller\Api\Companies(), 'update'])->methods('PUT');
    $vega->handle('/api/companies/{id}', [new \App\Controller\Api\Companies(), 'delete'])->methods('DELETE');

    $vega->handle('/api/devices', [new Devices(), 'index'])->methods('GET');
    $vega->handle('/api/devices', [new Devices(), 'store'])->methods('POST');
    $vega->handle('/api/devices/{id}', [new Devices(), 'update'])->methods('PUT');
    $vega->handle('/api/devices/{id}', [new Devices(), 'delete'])->methods('DELETE');
    
    $vega->handle('/api/geofences', [new \App\Controller\Api\Geofences(), 'index'])->methods('GET');
    $vega->handle('/api/geofences', [new \App\Controller\Api\Geofences(), 'store'])->methods('POST');
    $vega->handle('/api/geofences/{id}', [new \App\Controller\Api\Geofences(), 'update'])->methods('PUT');
    $vega->handle('/api/geofences/{id}', [new \App\Controller\Api\Geofences(), 'delete'])->methods('DELETE');

    $vega->handle('/api/sims', [new \App\Controller\Api\Sims(), 'index'])->methods('GET');
    $vega->handle('/api/sims', [new \App\Controller\Api\Sims(), 'store'])->methods('POST');
    $vega->handle('/api/sims/{id}', [new \App\Controller\Api\Sims(), 'update'])->methods('PUT');
    $vega->handle('/api/sims/{id}', [new \App\Controller\Api\Sims(), 'delete'])->methods('DELETE');
    
    $vega->handle('/api/users',  [new Users(), 'index'])->methods('GET');
    $vega->handle('/api/users',  [new Users(), 'store'])->methods('POST');
    $vega->handle('/api/users/{id}',  [new Users(), 'update'])->methods('PUT');
    $vega->handle('/api/users/{id}',  [new Users(), 'delete'])->methods('DELETE');
};
