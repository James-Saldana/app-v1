<?php

namespace Kite\Foundation\Http;

use Kite\Application;
use Kite\Exceptions\AuthorizationException;
use Kite\Http\Request;
use Kite\Support\MessageBag;
use Kite\Validation\ValidationException;

abstract class FormRequest
{
    /**
     * @var \Kite\Application
     */
    protected $app;

    /**
     * @var \Kite\Http\Request
     */
    protected $request;

    /**
     * @var \Kite\Validation\Validator|null
     */
    protected $validator;

    public function __construct(Application $app, Request $request)
    {
        $this->app = $app;
        $this->request = $request;
    }

    /**
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * @return array<string, string|array<int, string>>
     */
    abstract public function rules();

    /**
     * @return array<string, string>
     */
    public function messages()
    {
        return [];
    }

    /**
     * @return array<string, string>
     */
    public function attributes()
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData()
    {
        return $this->request->all();
    }

    /**
     * @return void
     */
    public function validateResolved()
    {
        if (!$this->authorize()) {
            throw new AuthorizationException('This action is unauthorized.');
        }
        $validator = $this->app->make('validator')->make(
            $this->validationData(),
            $this->rules(),
            $this->messages(),
            $this->attributes()
        );
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
        $this->validator = $validator;
    }

    /**
     * @return array<string, mixed>
     */
    public function validated()
    {
        if ($this->validator === null) {
            $this->validateResolved();
        }
        return $this->validator->validated();
    }

    /**
     * @return \Kite\Validation\Validator|null
     */
    public function validator()
    {
        return $this->validator;
    }

    /**
     * @return \Kite\Support\MessageBag
     */
    public function errors()
    {
        return $this->validator !== null ? $this->validator->errors() : new MessageBag();
    }

    /**
     * @return \Kite\Http\Request
     */
    public function request()
    {
        return $this->request;
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function input($key = null, $default = null)
    {
        return $this->request->input($key, $default);
    }

    /**
     * @return array<string, mixed>
     */
    public function all()
    {
        return $this->request->all();
    }
}
