<?php

namespace Kite\Validation;

use InvalidArgumentException;
use Kite\Support\Arr;
use Kite\Support\MessageBag;

class Validator
{
    /**
     * @var array<string, mixed>
     */
    protected $data;

    /**
     * @var array<string, array<int, string>>
     */
    protected $rules;

    /**
     * @var array<string, string>
     */
    protected $messages;

    /**
     * @var array<string, string>
     */
    protected $attributes;

    /**
     * @var \Kite\Support\MessageBag|null
     */
    protected $errors;

    /**
     * @var array<string, string>
     */
    protected static $defaultMessages = [
        'required' => 'The :attribute field is required.',
        'email' => 'The :attribute field must be a valid email address.',
        'min' => 'The :attribute field must be at least :min characters.',
        'max' => 'The :attribute field must not be greater than :max characters.',
        'string' => 'The :attribute field must be a string.',
        'numeric' => 'The :attribute field must be a number.',
        'integer' => 'The :attribute field must be an integer.',
        'boolean' => 'The :attribute field must be true or false.',
        'confirmed' => 'The :attribute confirmation does not match.',
        'in' => 'The selected :attribute is invalid.',
    ];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|array<int, string>> $rules
     * @param array<string, string> $messages
     * @param array<string, string> $attributes
     */
    public function __construct(array $data, array $rules, array $messages = [], array $attributes = [])
    {
        $this->data = $data;
        $this->rules = $this->normalizeRules($rules);
        $this->messages = $messages;
        $this->attributes = $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function data()
    {
        return $this->data;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules()
    {
        return $this->rules;
    }

    /**
     * @return bool
     */
    public function passes()
    {
        return !$this->runValidation()->any();
    }

    /**
     * @return bool
     */
    public function fails()
    {
        return !$this->passes();
    }

    /**
     * @return array<string, mixed>
     */
    public function validate()
    {
        if ($this->runValidation()->any()) {
            throw new ValidationException($this);
        }
        return $this->validated();
    }

    /**
     * @return \Kite\Support\MessageBag
     */
    public function errors()
    {
        return $this->runValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function validated()
    {
        $validated = [];
        foreach (array_keys($this->rules) as $attribute) {
            if (Arr::has($this->data, $attribute)) {
                Arr::set($validated, $attribute, Arr::get($this->data, $attribute));
            }
        }
        return $validated;
    }

    /**
     * @return \Kite\Support\MessageBag
     */
    protected function runValidation()
    {
        if ($this->errors !== null) {
            return $this->errors;
        }
        $this->errors = new MessageBag();
        foreach ($this->rules as $attribute => $rules) {
            foreach ($rules as $rule) {
                $parsed = $this->parseRule($rule);
                $name = $parsed[0];
                if ($name === 'nullable' || $name === 'sometimes') {
                    continue;
                }
                if (!$this->passesRule($attribute, $name, $parsed[1])) {
                    $this->errors->add($attribute, $this->message($attribute, $name, $parsed[1]));
                    break;
                }
            }
        }
        return $this->errors;
    }

    /**
     * @param string $attribute
     * @param string $rule
     * @param array<int, string> $parameters
     * @return bool
     */
    protected function passesRule($attribute, $rule, array $parameters)
    {
        $value = Arr::get($this->data, $attribute);
        switch ($rule) {
            case 'required':
                return !$this->isEmpty($value);
            case 'email':
                return $this->isEmpty($value) || is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
            case 'min':
                return $this->checkSize($value, $parameters, true);
            case 'max':
                return $this->checkSize($value, $parameters, false);
            case 'string':
                return $this->isEmpty($value) || is_string($value);
            case 'numeric':
                return $this->isEmpty($value) || is_numeric($value);
            case 'integer':
                return $this->isEmpty($value) || filter_var($value, FILTER_VALIDATE_INT) !== false;
            case 'boolean':
                return $this->isEmpty($value) || in_array($value, [true, false, 0, 1, '0', '1'], true);
            case 'confirmed':
                return $this->isEmpty($value) || $value === Arr::get($this->data, $attribute . '_confirmation');
            case 'in':
                return $this->isEmpty($value) || in_array((string) $value, $parameters, true);
        }
        if (!in_array($rule, static::customRuleNames(), true)) {
            throw new InvalidArgumentException("Validation rule [{$rule}] is not supported.");
        }
        return true;
    }

    /**
     * @return array<int, string>
     */
    protected static function customRuleNames()
    {
        return ['nullable', 'sometimes'];
    }

    /**
     * @param mixed $value
     * @param array<int, string> $parameters
     * @param bool $minimum
     * @return bool
     */
    protected function checkSize($value, array $parameters, $minimum)
    {
        if ($this->isEmpty($value)) {
            return true;
        }
        $limit = isset($parameters[0]) ? (float) $parameters[0] : 0.0;
        if (is_numeric($value)) {
            return $minimum ? (float) $value >= $limit : (float) $value <= $limit;
        }
        $length = function_exists('mb_strlen') ? mb_strlen((string) $value) : strlen((string) $value);
        return $minimum ? $length >= $limit : $length <= $limit;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    protected function isEmpty($value)
    {
        if ($value === null) {
            return true;
        }
        if (is_string($value)) {
            return trim($value) === '';
        }
        if (is_array($value)) {
            return count($value) === 0;
        }
        return false;
    }

    /**
     * @param string $attribute
     * @param string $rule
     * @param array<int, string> $parameters
     * @return string
     */
    protected function message($attribute, $rule, array $parameters)
    {
        $message = null;
        if (isset($this->messages[$attribute . '.' . $rule])) {
            $message = $this->messages[$attribute . '.' . $rule];
        } elseif (isset($this->messages[$rule])) {
            $message = $this->messages[$rule];
        } elseif (isset(static::$defaultMessages[$rule])) {
            $message = static::$defaultMessages[$rule];
        }
        if ($message === null) {
            $message = 'The :attribute field is invalid.';
        }
        $replacements = [
            ':attribute' => $this->attributeName($attribute),
            ':min' => isset($parameters[0]) ? $parameters[0] : '',
            ':max' => isset($parameters[0]) ? $parameters[0] : '',
            ':value' => is_scalar(Arr::get($this->data, $attribute)) ? (string) Arr::get($this->data, $attribute) : '',
        ];
        return strtr($message, $replacements);
    }

    /**
     * @param string $attribute
     * @return string
     */
    protected function attributeName($attribute)
    {
        if (isset($this->attributes[$attribute])) {
            return $this->attributes[$attribute];
        }
        return str_replace('_', ' ', $attribute);
    }

    /**
     * @param array<string, string|array<int, string>> $rules
     * @return array<string, array<int, string>>
     */
    protected function normalizeRules(array $rules)
    {
        $normalized = [];
        foreach ($rules as $attribute => $value) {
            $list = is_array($value) ? $value : explode('|', (string) $value);
            $normalized[$attribute] = [];
            foreach ($list as $rule) {
                $rule = trim((string) $rule);
                if ($rule !== '') {
                    $normalized[$attribute][] = $rule;
                }
            }
        }
        return $normalized;
    }

    /**
     * @param string $rule
     * @return array{0: string, 1: array<int, string>}
     */
    protected function parseRule($rule)
    {
        if (strpos($rule, ':') === false) {
            return [$rule, []];
        }
        $segments = explode(':', $rule, 2);
        return [$segments[0], array_map('trim', explode(',', $segments[1]))];
    }
}
