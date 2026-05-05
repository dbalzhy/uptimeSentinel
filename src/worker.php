<?php

/**
 * Background Worker Service.
 * This script consumes tasks from the RabbitMQ queue, performs HTTP health checks
 * on websites, updates their status in the database, and sends Telegram alerts
 * when a status change occurs.
 */

use App\Service\UptimeChecker;
use GuzzleHttp\Client;
use PhpAmqpLib\Channel\AMQPChannel;
use App\Repository\ServiceRepository;

$container = require __DIR__ . '/container.php';

/** @var UptimeChecker $checker */
$checker = $container->get(UptimeChecker::class);
/** @var Client $http */
$http = $container->get(Client::class);
/** @var AMQPChannel $channel */
$channel = $container->get(AMQPChannel::class);
/** @var ServiceRepository $serviceRepo */
$serviceRepo = $container->get(ServiceRepository::class);

$token = $_ENV['TELEGRAM_TOKEN'];
$apiUrl = "https://api.telegram.org/bot$token/";

echo "📥 Worker started. Waiting for tasks...\n";

/**
 * Main message processing callback.
 * * @param mixed $msg The incoming RabbitMQ message.
 */
$callback = function ($msg) use ($checker, $http, $apiUrl, $serviceRepo) {
    $data = json_decode($msg->body, true);
    $url = $data['url'] ?? null;
    $chatId = $data['chat_id'] ?? null;
    $serviceId = isset($data['service_id']) ? (int)$data['service_id'] : null;

    // Validate message payload
    if (!$url || !$chatId || !$serviceId) {
        echo "⚠️ Received incomplete data. Skipping task...\n";
        $msg->ack();
        return;
    }

    echo "🔍 Checking: $url (Service ID: $serviceId) for User: $chatId\n";

    // Execute the uptime check
    $result = $checker->check($url);
    $newStatus = $result['status'];

    // Fetch the previous status to determine if an alert is needed
    $previousStatus = $serviceRepo->getLastStatus($serviceId);

    /**
     * Send a notification only if the status has flipped.
     */
    if ($newStatus !== $previousStatus) {
        echo "🔄 Status change detected ($previousStatus -> $newStatus). Sending alert...\n";

        $emoji = ($newStatus === 'online') ? '✅' : '❌';
        $responseText = "📊 **Uptime Monitoring Alert**\n\n" .
            "URL: $url\n" .
            "Status: $emoji {$newStatus} (HTTP {$result['code']})\n" .
            "Response Time: {$result['response_time']}ms";

        try {
            $http->post($apiUrl . "sendMessage", [
                'json' => [
                    'chat_id' => $chatId,
                    'text' => $responseText,
                    'parse_mode' => 'Markdown'
                ]
            ]);
            echo "✅ Telegram notification delivered.\n";
        } catch (\Exception $e) {
            fwrite(STDERR, "❌ Telegram API Error: " . $e->getMessage() . PHP_EOL);
        }

        // Update the database with the new status and current timestamp
        $serviceRepo->updateStatus($serviceId, $newStatus);
    } else {
        echo "ℹ️ Status unchanged ($newStatus). Updating 'last_check' timestamp.\n";

        // Just refresh the last_check field to show the service is still being monitored
        $serviceRepo->updateLastCheck($serviceId);
    }

    $msg->ack();
};

/**
 * Prefetch Count (QoS):
 * Ensures the worker handles only one message at a time,
 * preventing overloading and allowing fair task distribution.
 */
$channel->basic_qos(null, 1, null);

// Define which queue to consume and link the callback
$channel->basic_consume($_ENV['QUEUE_NAME'], '', false, false, false, false, $callback);

// Keep the process alive to listen for new messages
while ($channel->is_consuming()) {
    $channel->wait();
}