<?php

namespace App\Support;

class ContactLog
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
        $this->path = (string) $path;
    }

    /**
     * @return string
     */
    public function path()
    {
        return $this->path;
    }

    /**
     * @param array<string, mixed> $contact
     * @param string $channel
     * @return array<string, mixed>
     */
    public function record(array $contact, $channel = 'web')
    {
        $entry = [
            'at' => gmdate('c'),
            'channel' => $channel,
            'contact' => [
                'name' => isset($contact['name']) ? $contact['name'] : null,
                'email' => isset($contact['email']) ? $contact['email'] : null,
                'message' => isset($contact['message']) ? $contact['message'] : null,
            ],
        ];
        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return $entry;
        }
        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($line !== false) {
            file_put_contents($this->path, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
        return $entry;
    }
}
