<?php

$router->group(['prefix' => 'api', 'middleware' => 'api'], function ($router) {
    $router->post('/contact', 'App\Http\Controllers\Api\ContactController@store')
        ->middleware(['auth:api', 'throttle:api'])
        ->name('api.contact.store');
});
