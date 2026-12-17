<?php

namespace Kite\Validation;

use Exception;
use Kite\Http\Response;
use Kite\Support\MessageBag;

class ValidationException extends Exception
{
    /**
     * @var \Kite\Validation\Validator
     */
    protected $validator;

    /**
     * @var \Kite\Http\Response|null
     */
    protected $response;

    /**
     * @var int
     */
    protected $status;

    /**
     * @var string|null
     */
    protected $redirectTo;

    /**
     * @param \Kite\Validation\Validator $validator
     * @param \Kite\Http\Response|null $response
     * @param int $status
     */
    public function __construct($validator, $response = null, $status = 422)
    {
        parent::__construct('The given data was invalid.');
        $this->validator = $validator;
        $this->response = $response;
        $this->status = (int) $status;
    }

    /**
     * @return \Kite\Validation\Validator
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
        return $this->validator->errors();
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errorBag()
    {
        return $this->errors()->toArray();
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData()
    {
        return $this->validator->data();
    }

    /**
     * @return int
     */
    public function status()
    {
        return $this->status;
    }

    /**
     * @return \Kite\Http\Response|null
     */
    public function getResponse()
    {
        return $this->response;
    }

    /**
     * @param \Kite\Http\Response $response
     * @return $this
     */
    public function withResponse(Response $response)
    {
        $this->response = $response;
        return $this;
    }

    /**
     * @return string|null
     */
    public function redirectTo()
    {
        return $this->redirectTo;
    }

    /**
     * @param string|null $url
     * @return $this
     */
    public function setRedirectTo($url)
    {
        $this->redirectTo = $url;
        return $this;
    }
}
