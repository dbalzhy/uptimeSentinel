<?php

namespace App\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

readonly class TelegramService
{
    private string $apiUrl;

    /**
     * @param Client $client The Guzzle HTTP client for making API requests.
     * @param string $token The Telegram Bot API secret token.
     */
    public function __construct(
        private Client $client,
        private string $token
    ) {
        $this->apiUrl = "https://api.telegram.org/bot{$this->token}/";
    }

    /**
     * Sends a text message to a specific Telegram chat.
     *
     * @param int    $chatId
     * @param string $text
     * @param array  $options
     *
     * @return void
     */
    public function sendMessage(int $chatId, string $text, array $options = []): void
    {
        $payload = array_merge([
            'chat_id' => $chatId,
            'text'    => $text,
        ], $options);

        try {
            $this->client->post($this->apiUrl . "sendMessage", [
                'json' => $payload
            ]);
        } catch (GuzzleException $e) {
            error_log("Telegram API Error (sendMessage): " . $e->getMessage());
        }
    }

    /**
     * Retrieves incoming updates from the Telegram Bot API using long polling.
     *
     * @param int $offset
     * @param int $timeout
     *
     * @return array
     */
    public function getUpdates(int $offset, int $timeout = 30): array
    {
        try {
            $response = $this->client->get($this->apiUrl . "getUpdates", [
                'query' => [
                    'offset'  => $offset,
                    'timeout' => $timeout
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            return $data['result'] ?? [];
        } catch (GuzzleException $e) {
            error_log("Telegram API Error (getUpdates): " . $e->getMessage());
            return [];
        }
    }
}