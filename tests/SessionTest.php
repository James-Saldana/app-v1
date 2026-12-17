<?php

use Kite\Session\Storage\ArrayStorage;
use Kite\Session\Store;

$fresh = function () {
    $store = new Store(new ArrayStorage());
    $store->start();
    return $store;
};

return [
    'session starts with a token' => function () use ($fresh) {
        $store = $fresh();
        ok($store->isStarted(), 'started');
        ok(is_string($store->token()), 'token is a string');
        eq(40, strlen($store->token()), 'token length');
        ok($store->has('_flash'), 'flash bucket exists');
    },

    'flash data survives exactly one request' => function () use ($fresh) {
        $store = $fresh();
        $store->flash('status', 'Saved');
        eq('Saved', $store->get('status'), 'visible in the same request');
        $store->save();

        $store->start();
        eq('Saved', $store->get('status'), 'visible in the next request');
        $store->save();

        $store->start();
        eq(null, $store->get('status'), 'aged out after one request');
    },

    'now flashes for the current request only' => function () use ($fresh) {
        $store = $fresh();
        $store->now('status', 'Now');
        eq('Now', $store->get('status'), 'visible now');
        $store->save();

        $store->start();
        eq(null, $store->get('status'), 'not visible next request');
    },

    'keep extends a flash by one request' => function () use ($fresh) {
        $store = $fresh();
        $store->flash('status', 'Kept');
        $store->save();

        $store->start();
        eq('Kept', $store->get('status'), 'visible once');
        $store->keep('status');
        $store->save();

        $store->start();
        eq('Kept', $store->get('status'), 'kept one extra request');
        $store->save();

        $store->start();
        eq(null, $store->get('status'), 'expired afterwards');
    },

    'reflash keeps every old flash value' => function () use ($fresh) {
        $store = $fresh();
        $store->flash('status', 'Saved');
        $store->flash('notice', 'Heads up');
        $store->save();

        $store->start();
        $store->reflash();
        $store->save();

        $store->start();
        eq('Saved', $store->get('status'), 'status reflashed');
        eq('Heads up', $store->get('notice'), 'notice reflashed');
        $store->save();

        $store->start();
        eq(null, $store->get('status'), 'status expired');
        eq(null, $store->get('notice'), 'notice expired');
    },

    'flash input is available through old input helpers' => function () use ($fresh) {
        $store = $fresh();
        $store->flashInput(['name' => 'Ada', 'email' => '']);
        $store->save();

        $store->start();
        eq(['name' => 'Ada', 'email' => ''], $store->getOldInput(), 'old input array');
        eq('Ada', $store->getOldInput('name'), 'single value');
        eq('fallback', $store->getOldInput('missing', 'fallback'), 'default');
        ok($store->hasOldInput('name'), 'has old input');
        ok(!$store->hasOldInput('missing'), 'missing old input');
        $store->save();

        $store->start();
        eq(null, $store->getOldInput('name'), 'old input aged out');
    },

    'pull reads and forgets a value' => function () use ($fresh) {
        $store = $fresh();
        $store->put('cart', ['a', 'b']);
        eq(['a', 'b'], $store->pull('cart'), 'pulled value');
        ok(!$store->has('cart'), 'value forgotten');
    },

    'invalidate clears data and rotates the token' => function () use ($fresh) {
        $store = $fresh();
        $token = $store->token();
        $store->put('user_id', 5);
        $store->invalidate();
        eq(null, $store->get('user_id'), 'data cleared');
        ok($store->token() !== $token, 'token rotated');
    },

    'array storage keeps the session id stable until regenerated' => function () {
        $storage = new ArrayStorage();
        $store = new Store($storage, 'test_session');
        $store->start();
        $first = $store->getId();
        eq($first, $store->getId(), 'stable id');
        $store->regenerate();
        ok($store->getId() !== $first, 'regenerated id');
    },
];
