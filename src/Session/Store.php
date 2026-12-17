<?php

namespace Kite\Session;

use Kite\Session\Storage\SessionStorage;
use Kite\Support\Arr;

class Store
{
    const FLASH_KEY = '_flash';

    /**
     * @var \Kite\Session\Storage\SessionStorage
     */
    protected $storage;

    /**
     * @var string
     */
    protected $name;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [];

    /**
     * @var bool
     */
    protected $started = false;

    /**
     * @param \Kite\Session\Storage\SessionStorage $storage
     * @param string $name
     */
    public function __construct(SessionStorage $storage, $name = 'kite_session')
    {
        $this->storage = $storage;
        $this->name = $name;
    }

    /**
     * @return $this
     */
    public function start()
    {
        if ($this->started) {
            return $this;
        }
        $this->attributes = $this->storage->load();
        if (!$this->has('_token')) {
            $this->regenerateToken();
        }
        if (!$this->has(static::FLASH_KEY)) {
            $this->put(static::FLASH_KEY, ['old' => [], 'new' => []]);
        }
        $this->started = true;
        return $this;
    }

    /**
     * @return bool
     */
    public function isStarted()
    {
        return $this->started;
    }

    /**
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * @return string
     */
    public function getId()
    {
        return $this->storage->getId();
    }

    /**
     * @return void
     */
    public function save()
    {
        $this->ageFlashData();
        $this->storage->save($this->attributes);
        $this->started = false;
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function get($key, $default = null)
    {
        return Arr::get($this->attributes, $key, $default);
    }

    /**
     * @param string|array<string, mixed> $key
     * @param mixed $value
     * @return void
     */
    public function put($key, $value = null)
    {
        if (!is_array($key)) {
            $key = [$key => $value];
        }
        foreach ($key as $name => $current) {
            Arr::set($this->attributes, $name, $current);
        }
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function push($key, $value)
    {
        $array = $this->get($key, []);
        if (!is_array($array)) {
            $array = [];
        }
        $array[] = $value;
        $this->put($key, $array);
    }

    /**
     * @param string $key
     * @return bool
     */
    public function has($key)
    {
        return Arr::has($this->attributes, $key);
    }

    /**
     * @param string $key
     * @return bool
     */
    public function exists($key)
    {
        $value = $this->get($key);
        return $value !== null;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function missing($key)
    {
        return !$this->has($key);
    }

    /**
     * @param string|array<int, string> $keys
     * @return void
     */
    public function forget($keys)
    {
        foreach ((array) $keys as $key) {
            if (array_key_exists($key, $this->attributes)) {
                unset($this->attributes[$key]);
                continue;
            }
            $segments = explode('.', $key);
            $target = &$this->attributes;
            $found = true;
            while (count($segments) > 1) {
                $segment = array_shift($segments);
                if (!isset($target[$segment]) || !is_array($target[$segment])) {
                    $found = false;
                    break;
                }
                $target = &$target[$segment];
            }
            if ($found) {
                unset($target[array_shift($segments)]);
            }
        }
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function pull($key, $default = null)
    {
        $value = $this->get($key, $default);
        $this->forget($key);
        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all()
    {
        return $this->attributes;
    }

    /**
     * @param array<string, mixed> $attributes
     * @return void
     */
    public function replace(array $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * @return void
     */
    public function flush()
    {
        $this->attributes = [];
        $this->storage->flush();
    }

    /**
     * @return void
     */
    public function invalidate()
    {
        $this->flush();
        $this->regenerateToken();
    }

    /**
     * @param bool $destroy
     * @return void
     */
    public function regenerate($destroy = false)
    {
        $this->storage->regenerate();
        $this->regenerateToken();
    }

    /**
     * @return string|null
     */
    public function token()
    {
        $token = $this->get('_token');
        return is_string($token) ? $token : null;
    }

    /**
     * @return void
     */
    public function regenerateToken()
    {
        $this->put('_token', bin2hex(random_bytes(20)));
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function flash($key, $value)
    {
        $this->put($key, $value);
        $this->removeFromOldFlashData([$key]);
        $this->mergeNewFlashes([$key]);
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function now($key, $value)
    {
        $this->put($key, $value);
        $this->removeFromNewFlashData([$key]);
        $this->push(static::FLASH_KEY . '.old', $key);
    }

    /**
     * @param string|array<int, string>|null $keys
     * @return void
     */
    public function keep($keys = null)
    {
        $keys = $keys === null ? (array) $this->get(static::FLASH_KEY . '.old', []) : (array) $keys;
        $this->mergeNewFlashes($keys);
        $this->removeFromOldFlashData($keys);
    }

    /**
     * @return void
     */
    public function reflash()
    {
        $this->keep($this->get(static::FLASH_KEY . '.old', []));
    }

    /**
     * @return void
     */
    public function ageFlashData()
    {
        $this->forget((array) $this->get(static::FLASH_KEY . '.old', []));
        $this->put(static::FLASH_KEY . '.old', $this->get(static::FLASH_KEY . '.new', []));
        $this->put(static::FLASH_KEY . '.new', []);
    }

    /**
     * @param array<string, mixed> $input
     * @return void
     */
    public function flashInput(array $input)
    {
        $this->flash('_old_input', $input);
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function getOldInput($key = null, $default = null)
    {
        $input = $this->get('_old_input', []);
        if ($key === null) {
            return $input;
        }
        if (!is_array($input)) {
            return $default;
        }
        return array_key_exists($key, $input) ? $input[$key] : $default;
    }

    /**
     * @param string|null $key
     * @return bool
     */
    public function hasOldInput($key = null)
    {
        if ($key === null) {
            return count((array) $this->getOldInput()) > 0;
        }
        $input = $this->getOldInput();
        return is_array($input) && array_key_exists($key, $input);
    }

    /**
     * @return string
     */
    public function previousUrl()
    {
        $url = $this->get('_previous.url');
        return is_string($url) ? $url : '';
    }

    /**
     * @param string $url
     * @return void
     */
    public function setPreviousUrl($url)
    {
        $this->put('_previous.url', $url);
    }

    /**
     * @param array<int, string> $keys
     * @return void
     */
    protected function mergeNewFlashes(array $keys)
    {
        $values = (array) $this->get(static::FLASH_KEY . '.new', []);
        $this->put(static::FLASH_KEY . '.new', array_values(array_unique(array_merge($values, $keys))));
    }

    /**
     * @param array<int, string> $keys
     * @return void
     */
    protected function removeFromOldFlashData(array $keys)
    {
        $values = (array) $this->get(static::FLASH_KEY . '.old', []);
        $this->put(static::FLASH_KEY . '.old', array_values(array_diff($values, $keys)));
    }

    /**
     * @param array<int, string> $keys
     * @return void
     */
    protected function removeFromNewFlashData(array $keys)
    {
        $values = (array) $this->get(static::FLASH_KEY . '.new', []);
        $this->put(static::FLASH_KEY . '.new', array_values(array_diff($values, $keys)));
    }
}
