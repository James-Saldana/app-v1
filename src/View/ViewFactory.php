<?php

namespace Kite\View;

use InvalidArgumentException;
use Throwable;

class ViewFactory
{
    /**
     * @var array<int, string>
     */
    protected $paths = [];

    /**
     * @var array<string, mixed>
     */
    protected $shared = [];

    /**
     * @param array<int, string>|string $paths
     */
    public function __construct($paths = [])
    {
        foreach ((array) $paths as $path) {
            $this->addPath($path);
        }
    }

    /**
     * @param string $path
     * @return $this
     */
    public function addPath($path)
    {
        $path = rtrim((string) $path, '/\\');
        if ($path !== '' && !in_array($path, $this->paths, true)) {
            $this->paths[] = $path;
        }
        return $this;
    }

    /**
     * @return array<int, string>
     */
    public function getPaths()
    {
        return $this->paths;
    }

    /**
     * @param string $key
     * @param mixed $value
     * @return $this
     */
    public function share($key, $value)
    {
        $this->shared[$key] = $value;
        return $this;
    }

    /**
     * @param array<string, mixed> $values
     * @return $this
     */
    public function shareMany(array $values)
    {
        foreach ($values as $key => $value) {
            $this->share($key, $value);
        }
        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getShared()
    {
        return $this->shared;
    }

    /**
     * @param string $view
     * @return bool
     */
    public function exists($view)
    {
        return $this->find($view) !== null;
    }

    /**
     * @param string $view
     * @param array<string, mixed> $data
     * @return \Kite\View\View
     */
    public function make($view, array $data = [])
    {
        $path = $this->find($view);
        if ($path === null) {
            throw new InvalidArgumentException("View [{$view}] not found.");
        }
        return new View($this, $view, $path, array_merge($this->shared, $data));
    }

    /**
     * @param string $view
     * @param array<string, mixed> $data
     * @return string
     */
    public function render($view, array $data = [])
    {
        return $this->make($view, $data)->render();
    }

    /**
     * @param array<int, string> $views
     * @param array<string, mixed> $data
     * @return string|null
     */
    public function first(array $views, array $data = [])
    {
        foreach ($views as $view) {
            if ($this->exists($view)) {
                return $this->render($view, $data);
            }
        }
        return null;
    }

    /**
     * @param string $path
     * @param array<string, mixed> $data
     * @return string
     */
    public function renderFile($path, array $data = [])
    {
        return $this->evaluate($path, array_merge($this->shared, $data));
    }

    /**
     * @param string $view
     * @return string|null
     */
    protected function find($view)
    {
        $view = str_replace('.', '/', trim((string) $view, '/'));
        foreach ($this->paths as $base) {
            $candidate = $base . '/' . $view . '.php';
            if (is_file($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    /**
     * @param string $file
     * @param array<string, mixed> $data
     * @return string
     */
    protected function evaluate($file, array $data)
    {
        if (!is_file($file)) {
            throw new InvalidArgumentException("View file [{$file}] not found.");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
