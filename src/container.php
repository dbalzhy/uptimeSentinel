<?php

use App\Service\QueueService;
use App\Service\TelegramService;
use DI\ContainerBuilder;
use App\Repository\UserRepository;
use App\Repository\ServiceRepository;
use App\Service\UptimeChecker;
use Dotenv\Dotenv;
use GuzzleHttp\Client;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Channel\AMQPChannel;
use Psr\Container\ContainerInterface;

/**
 * Dependency Injection Container Configuration.
 * This script initializes environment variables and defines how
 * different services and repositories are instantiated.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables from the .env file
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

$containerBuilder = new ContainerBuilder();

/**
 * Define service definitions within the container.
 */
$containerBuilder->addDefinitions([

    /**
     * HTTP Client for external requests (Telegram API and Uptime checks).
     */
    Client::class => function () {
        return new Client([
            'timeout' => 10,
            'allow_redirects' => true,
        ]);
    },

    /**
     * Establish a persistent connection to the RabbitMQ Message Broker.
     */
    AMQPStreamConnection::class => function () {
        $connection = new AMQPStreamConnection(
            $_ENV['RABBITMQ_HOST'],
            $_ENV['RABBITMQ_PORT'],
            $_ENV['RABBITMQ_USER'],
            $_ENV['RABBITMQ_PASS']
        );

        // Ensure the connection is gracefully closed on script termination
        register_shutdown_function(function () use ($connection) {
            if ($connection->isConnected()) {
                $connection->close();
            }
        });

        return $connection;
    },

    /**
     * Declare and return an AMQP Channel for message operations.
     */
    AMQPChannel::class => function (ContainerInterface $c) {
        $connection = $c->get(AMQPStreamConnection::class);
        $channel = $connection->channel();
        // Ensure the queue exists before using it
        $channel->queue_declare($_ENV['QUEUE_NAME'], false, true, false, false);
        return $channel;
    },

    /**
     * PostgreSQL Database Connection using PDO.
     */
    PDO::class => function () {
        $dsn = "pgsql:host={$_ENV['DB_HOST']};port={$_ENV['DB_PORT']};dbname={$_ENV['DB_DATABASE']}";
        return new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    },

    /**
     * Telegram Bot API Service.
     */
    TelegramService::class => function (ContainerInterface $c) {
        $client = $c->get(Client::class);
        $token  = $_ENV['TELEGRAM_TOKEN'];

        return new TelegramService($client, $token);
    },

    /**
     * Repositories and Domain Services are autowired for efficiency.
     */
    UserRepository::class => \DI\autowire(),
    ServiceRepository::class => \DI\autowire(),
    UptimeChecker::class => \DI\autowire(),
    QueueService::class => \DI\autowire(),
]);

try {
    return $containerBuilder->build();
} catch (Exception $e) {
    error_log("Critical Container Error: " . $e->getMessage());

    fwrite(STDERR, "Fatal Error: Dependency Container could not be built.\n");
    exit(1);
}