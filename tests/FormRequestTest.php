<?php

use Kite\Application;
use Kite\Exceptions\AuthorizationException;
use Kite\Foundation\Http\FormRequest;
use Kite\Http\Request;
use Kite\Validation\ValidationException;

class ContactFormRequest extends FormRequest
{
    public function rules()
    {
        return [
            'name' => 'required|min:2',
            'email' => 'required|email',
        ];
    }

    public function attributes()
    {
        return ['name' => 'full name'];
    }
}

class DeniedFormRequest extends FormRequest
{
    public function authorize()
    {
        return false;
    }

    public function rules()
    {
        return ['name' => 'required'];
    }
}

$makeApp = function (array $body) {
    $app = new Application(sys_get_temp_dir());
    $request = new Request('POST', '/contact', [], $body);
    $app->instance('request', $request);
    $app->instance(Request::class, $request);
    return $app;
};

return [
    'form request validation runs through the container' => function () use ($makeApp) {
        $app = $makeApp(['name' => 'A', 'email' => 'not-an-email']);
        $exception = throws(ValidationException::class, function () use ($app) {
            $app->call(function (ContactFormRequest $form) {
                return $form->validated();
            });
        });
        ok($exception->errors()->has('name'), 'name error');
        ok($exception->errors()->has('email'), 'email error');
        eq('The full name field must be at least 2 characters.', $exception->errors()->first('name'), 'attribute label used');
    },

    'valid form requests expose validated data only' => function () use ($makeApp) {
        $app = $makeApp(['name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'unrelated' => 'value']);
        $validated = $app->call(function (ContactFormRequest $form) {
            return $form->validated();
        });
        eq(['name' => 'Ada Lovelace', 'email' => 'ada@example.com'], $validated, 'validated subset');
    },

    'validation data comes from the request' => function () use ($makeApp) {
        $app = $makeApp(['name' => 'Ada', 'email' => 'ada@example.com']);
        $form = $app->make(ContactFormRequest::class);
        eq(['name' => 'Ada', 'email' => 'ada@example.com'], $form->validationData(), 'validation data');
        eq('Ada', $form->input('name'), 'input passthrough');
        ok($form->request() instanceof Request, 'request accessible');
    },

    'authorize returning false blocks the request' => function () use ($makeApp) {
        $app = $makeApp(['name' => 'Ada']);
        $form = $app->make(DeniedFormRequest::class);
        throws(AuthorizationException::class, function () use ($form) {
            $form->validateResolved();
        });
    },

    'errors are empty before validation' => function () use ($makeApp) {
        $app = $makeApp(['name' => 'Ada']);
        $form = $app->make(ContactFormRequest::class);
        eq(0, $form->errors()->count(), 'no errors yet');
        eq(null, $form->validator(), 'validator not run yet');
    },
];
