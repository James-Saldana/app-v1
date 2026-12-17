<?php

use Kite\Validation\ValidationException;
use Kite\Validation\Validator;

return [
    'required, min and email rules fail together' => function () {
        $validator = new Validator(
            ['name' => 'A', 'email' => 'not-an-email', 'message' => 'short'],
            [
                'name' => 'required|min:2',
                'email' => 'required|email',
                'message' => 'required|min:10',
            ]
        );
        ok($validator->fails(), 'validation fails');
        eq(3, $validator->errors()->count(), 'three errors');
        eq('The name field must be at least 2 characters.', $validator->errors()->first('name'), 'min message');
        eq('The email field must be a valid email address.', $validator->errors()->first('email'), 'email message');
    },

    'valid data passes and returns only validated keys' => function () {
        $validator = new Validator(
            ['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'message' => 'Hello there, this is long enough.', 'extra' => 'ignored'],
            [
                'name' => 'required|min:2',
                'email' => 'required|email',
                'message' => 'required|min:10',
            ]
        );
        ok($validator->passes(), 'passes');
        eq(0, $validator->errors()->count(), 'no errors');
        eq(
            ['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'message' => 'Hello there, this is long enough.'],
            $validator->validated(),
            'validated subset'
        );
    },

    'validate throws a validation exception with 422 status' => function () {
        $exception = throws(ValidationException::class, function () {
            (new Validator(['email' => 'nope'], ['email' => 'email']))->validate();
        });
        eq(422, $exception->status(), 'status');
        eq('The given data was invalid.', $exception->getMessage(), 'message');
        ok($exception->errors()->has('email'), 'error bag has email');
    },

    'custom messages and attribute labels are used' => function () {
        $validator = new Validator(
            ['name' => ''],
            ['name' => 'required'],
            ['name.required' => 'Please tell us your name.'],
            ['name' => 'full name']
        );
        eq('Please tell us your name.', $validator->errors()->first('name'), 'custom message');

        $default = new Validator(['name' => ''], ['name' => 'required'], [], ['name' => 'full name']);
        eq('The full name field is required.', $default->errors()->first('name'), 'attribute label');
    },

    'optional fields skip type rules when empty' => function () {
        ok((new Validator(['email' => ''], ['email' => 'email']))->passes(), 'empty email allowed');
        ok((new Validator(['age' => ''], ['age' => 'integer']))->passes(), 'empty integer allowed');
    },

    'numeric min compares values and string min compares length' => function () {
        ok((new Validator(['age' => '5'], ['age' => 'min:18']))->fails(), 'numeric min fails');
        ok((new Validator(['age' => '21'], ['age' => 'min:18']))->passes(), 'numeric min passes');
        ok((new Validator(['code' => 'abc'], ['code' => 'min:5']))->fails(), 'string min fails');
    },

    'max, in and confirmed rules are supported' => function () {
        ok((new Validator(['bio' => str_repeat('x', 11)], ['bio' => 'max:10']))->fails(), 'max fails');
        ok((new Validator(['role' => 'owner'], ['role' => 'in:admin,staff']))->fails(), 'in fails');
        ok((new Validator(['password' => 'a', 'password_confirmation' => 'b'], ['password' => 'confirmed']))->fails(), 'confirmed fails');
    },

    'unsupported rules are rejected' => function () {
        throws(InvalidArgumentException::class, function () {
            (new Validator(['x' => 'y'], ['x' => 'unheard_of']))->passes();
        });
    },

    'rule strings and arrays are normalized' => function () {
        $validator = new Validator(['name' => 'Ada'], ['name' => ['required', 'min:2']]);
        ok($validator->passes(), 'array rules');
        eq(['required', 'min:2'], $validator->rules()['name'], 'normalized rule list');
    },
];
