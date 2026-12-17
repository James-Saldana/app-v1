<?php

namespace Kite\RateLimiting;

use RuntimeException;

class FileStore
{
    /**
     * @var string
     */
    protected $path;

    /**
     * @param string $path
     */
    public function __construct($path)
    {
        $this->path = rtrim((string) $path, '/\\');
    }

    /**
     * @return string
     */
    public function getPath()
    {
        return $this->path;
    }

    /**
     * @param string $key
     * @return array{count: int, reset: int}|null
     */
    public function get($key)
    {
        $record = $this->read($key);
        if ($record === null) {
            return null;
        }
        if ($record['reset'] <= time()) {
            $this->delete($key);
            return null;
        }
        return $record;
    }

    /**
     * @param string $key
     * @param int $decaySeconds
     * @return array{count: int, reset: int}
     */
    public function increment($key, $decaySeconds = 60)
    {
        $this->ensureDirectory();
        $file = $this->pathFor($key);
        $handle = fopen($file, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the rate limit file [' . $file . '].');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the rate limit file [' . $file . '].');
            }
            $contents = stream_get_contents($handle);
            $record = json_decode((string) $contents, true);
            $now = time();
            if (!is_array($record) || !isset($record['count'], $record['reset']) || (int) $record['reset'] <= $now) {
                $record = ['count' => 0, 'reset' => $now + max(1, (int) $decaySeconds)];
            }
            $record['count'] = (int) $record['count'] + 1;
            $record['reset'] = (int) $record['reset'];
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($record));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
        return $record;
    }

    /**
     * @param string $key
     * @return void
     */
    public function delete($key)
    {
        $file = $this->pathFor($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * @return int
     */
    public function prune()
    {
        if (!is_dir($this->path)) {
            return 0;
        }
        $removed = 0;
        $now = time();
        foreach ((array) glob($this->path . '/*.json') as $file) {
            $contents = @file_get_contents($file);
            $record = json_decode((string) $contents, true);
            if (!is_array($record) || !isset($record['reset']) || (int) $record['reset'] <= $now) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }
        return $removed;
    }

    /**
     * @param string $key
     * @return array{count: int, reset: int}|null
     */
    protected function read($key)
    {
        $file = $this->pathFor($key);
        if (!is_file($file)) {
            return null;
        }
        $contents = @file_get_contents($file);
        if ($contents === false) {
            return null;
        }
        $record = json_decode($contents, true);
        if (!is_array($record) || !isset($record['count'], $record['reset'])) {
            return null;
        }
        return ['count' => (int) $record['count'], 'reset' => (int) $record['reset']];
    }

    /**
     * @param string $key
     * @return string
     */
    public function pathFor($key)
    {
        return $this->path . '/' . sha1((string) $key) . '.json';
    }

    /**
     * @return void
     */
    protected function ensureDirectory()
    {
        if (is_dir($this->path)) {
            return;
        }
        if (!mkdir($this->path, 0775, true) && !is_dir($this->path)) {
            throw new RuntimeException('Unable to create the rate limit directory [' . $this->path . '].');
        }
    }
}
