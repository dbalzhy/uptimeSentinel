<?php

namespace App\Service;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;

class QueueService
{
    /**
     * @param AMQPChannel $channel The RabbitMQ channel instance used for communication.
     */
    public function __construct(
        private readonly AMQPChannel $channel
    ) {}

    /**
     * Pushes a data array onto the message queue.
     * The data is JSON-encoded and the message is marked as persistent
     * to ensure delivery even if the message broker restarts.
     *
     * @param array $data
     *
     * @return void
     */
    public function push(array $data): void
    {
        $msg = new AMQPMessage(json_encode($data), [
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            'content_type' => 'application/json'
        ]);

        $this->channel->basic_publish($msg, '', $_ENV['QUEUE_NAME']);
    }
}