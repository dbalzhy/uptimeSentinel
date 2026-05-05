<?php

/**
 * Task Scheduler Script.
 * This script retrieves all monitored services from the database
 * and dispatches check tasks to the message queue for workers to process.
 */

$container = require __DIR__ . '/container.php';

use App\Service\QueueService;

/** @var PDO $db */
$db = $container->get(PDO::class);
/** @var QueueService $queue */
$queue = $container->get(QueueService::class);

try {
    /**
     * Fetch all registered services along with their owner's chat ID.
     * We use a JOIN to ensure we have the telegram destination for each URL.
     */
    $stmt = $db->query("SELECT u.chat_id, s.url, s.id FROM services s JOIN users u ON s.user_id = u.id");
    $services = $stmt->fetchAll();

    echo "📊 Found services to check: " . count($services) . "\n";

    foreach ($services as $service) {
        // Dispatch the monitoring task to RabbitMQ
        $queue->push([
            'chat_id' => $service['chat_id'],
            'url' => $service['url'],
            'service_id' => $service['id']
        ]);
        echo "📥 Queued for background check: {$service['url']} (ID: {$service['id']})\n";
    }

    echo "✅ All tasks have been successfully distributed.\n";

} catch (Exception $e) {
    error_log("Scheduler Error: " . $e->getMessage());
    echo "❌ An error occurred. Please check the logs.\n";
}