<?php

/**
 * Main Entry Point for the Telegram Bot.
 * This script initializes the application and starts a long-polling loop
 * to process incoming user messages.
 */

$container = require __DIR__ . '/container.php';

use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use App\Service\QueueService;
use App\Service\TelegramService;

/** @var ServiceRepository $serviceRepo */
$serviceRepo = $container->get(ServiceRepository::class);
/** @var QueueService $queue */
$queue = $container->get(QueueService::class);
/** @var TelegramService $telegramService */
$telegramService = $container->get(TelegramService::class);
/** @var UserRepository $userRepo */
$userRepo = $container->get(UserRepository::class);

// Initialize offset for Telegram updates to avoid processing same messages twice
$offset = 0;

echo "🚀 Бот запущен...\n";

/**
 * Main execution loop (Long Polling)
 */
while (true) {
    try {
        // Fetch new updates from Telegram API
        $updates = $telegramService->getUpdates($offset);

        foreach ($updates as $update) {
            // Update offset to mark current message as processed
            $offset = $update['update_id'] + 1;

            $message = $update['message'] ?? null;
            $username = $update['message']['from']['username'] ?? 'anonymous';

            // Basic validation: ignore non-text messages
            if (!$message || !isset($message['text'])) continue;

            $chatId = $message['chat']['id'];
            $text = trim($message['text']);

            /**
             * Command: /start
             * Registers a new user or welcomes back existing ones.
             */
            if ($text === '/start') {
                $existingUser = $userRepo->findUser($chatId);

                if (!$existingUser) {
                    // Сохранение пользователя
                    $userRepo->saveUser($chatId, $username);
                    $reply = "Hello, $username! You have been successfully registered. Send me a URL to monitor.";
                    echo "🆕 New user registered: $chatId\n";
                } else {
                    $reply = "Welcome back, $username!";
                    echo "🏠 Existing user returning: $chatId\n";
                }

                $telegramService->sendMessage($chatId, $reply);

                continue;
            }

            /**
             * Command: /add [URL]
             * Validates URL, prevents duplicates, and pushes a check task to the queue.
             */
            if (str_starts_with($text, '/add')) {
                $parts = explode(' ', $text, 2);
                $url = isset($parts[1]) ? trim($parts[1]) : '';

                if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                    $telegramService->sendMessage($chatId, "❌ Usage: /add https://example.com");

                    continue;
                }

                // Check for duplicate entry for this specific user
                if ($serviceRepo->isServiceExists($chatId, $url)) {
                    $telegramService->sendMessage($chatId, "⚠️ This website is already in your monitoring list!");

                    continue;
                }

                // Save service to database and dispatch task to RabbitMQ
                $serviceId = $serviceRepo->addService($chatId, $url);
                $queue->push([
                    'chat_id' => $chatId,
                    'url' => $url,
                    'service_id' => $serviceId
                ]);
                $telegramService->sendMessage($chatId, "✅ Added! I will start monitoring in the background...");
            }

            /**
             * Command: /list
             * Displays all monitored services and their current statuses.
             */
            if ($text === '/list') {
                $services = $serviceRepo->getServicesByChatId($chatId);

                if (empty($services)) {
                    $msg = "Your list is empty. Add a site using `/add [url]`";
                } else {
                    $msg = "📋 **Your Monitored Websites:**\n\n";
                    foreach ($services as $index => $s) {
                        $num = $index + 1;
                        $status = $s['last_status'] ?? 'pending';
                        $emoji = ($status === 'online') ? '✅' : (($status === 'offline') ? '❌' : '⏳');

                        $msg .= "$num. $emoji [{$s['url']}]({$s['url']})\n";
                    }
                }

                $telegramService->sendMessage($chatId, $msg, [
                    'parse_mode' => 'Markdown',
                    'disable_web_page_preview' => true
                ]);
            }
        }
    } catch (\Exception $e) {
        // Handle unexpected errors and prevent the loop from crashing
        fwrite(STDERR, "❌ Error: " . $e->getMessage() . PHP_EOL);
        sleep(2);
    }
}