<?php

namespace App\Services\Chatbot;

class MessageCatalogService
{
    /**
     * @param array<string,mixed> $replace
     */
    public function get(string $key, array $replace = []): string
    {
        $messages = config('chatbot.messages', []);

        $message = null;

        if (is_array($messages) && array_key_exists($key, $messages)) {
            $message = $messages[$key];
        }

        if (! is_string($message) || trim($message) === '') {
            $message = config('chatbot.messages.' . $key);
        }

        if (! is_string($message) || trim($message) === '') {
            return $key;
        }

        foreach ($replace as $name => $value) {
            $message = str_replace('{' . $name . '}', (string) $value, $message);
        }

        return $message;
    }
}
