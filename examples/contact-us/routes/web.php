<?php

$router->get('/', function () {
    return redirect()->route('contact.show');
})->name('home');

$router->group(['middleware' => 'web'], function ($router) {
    $router->get('/contact', 'App\Http\Controllers\ContactController@show')->name('contact.show');

    $router->post('/contact', 'App\Http\Controllers\ContactController@store')
        ->middleware('throttle:10,1')
        ->name('contact.store');
});
