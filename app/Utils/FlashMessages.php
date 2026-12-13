<?php

declare(strict_types=1);

namespace App\Utils;

use flight\Session;

class FlashMessages
{
    private const KEY = 'flash_messages';

    public function __construct(private Session $session)
    {
    }

    private function add(string $type, string $message): void
    {
        $items = $this->session->get(self::KEY, []);
        if (!is_array($items)) {
            $items = [];
        }
        $items[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::KEY, $items);
    }

    public function success(string $message): void
    {
        $this->add('success', $message);
    }

    public function error(string $message): void
    {
        $this->add('error', $message);
    }

    public function info(string $message): void
    {
        $this->add('info', $message);
    }

    /** @return array<int, array{type:string, message:string}> */
    public function consume(): array
    {
        $items = $this->session->get(self::KEY, []);
        $this->session->delete(self::KEY);
        if (!is_array($items)) {
            return [];
        }

        $messages = [];
        foreach ($items as $item) {
            if (
                is_array($item)
                && isset($item['type'], $item['message'])
                && is_string($item['type'])
                && is_string($item['message'])
            ) {
                $messages[] = ['type' => $item['type'], 'message' => $item['message']];
            }
        }

        return $messages;
    }
}
