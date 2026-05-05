<?php

declare(strict_types=1);

namespace App\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

readonly class UptimeChecker
{
    /**
     * @param Client $client
     */
    public function __construct(private Client $client) {}

    /**
     * Performs an HTTP GET request to the specified URL and measures availability.
     *  It captures the response status code and calculates the response time
     *  in milliseconds using high-resolution monotonic time.
     *
     * @param string $url
     *
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function check(string $url): array
    {
        try {
            $startTime = hrtime(true);
            $response = $this->client->get($url);
            $duration = (int) round((hrtime(true) - $startTime) / 1e+6);

            return [
                'status' => 'online',
                'code' => $response->getStatusCode(),
                'response_time' => $duration
            ];
        } catch (RequestException $e) {
            return [
                'status' => 'offline',
                'code' => $e->hasResponse() ? $e->getResponse()->getStatusCode() : 500,
                'error' => $e->getMessage()
            ];
        }
    }
}
