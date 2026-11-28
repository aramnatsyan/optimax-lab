<?php
// load Composer's autoloader so php-amqplib classes can be used
require __DIR__ . '/../vendor/autoload.php';

// import the class that opens a TCP connection to RabbitMQ
use PhpAmqpLib\Connection\AMQPStreamConnection;

// helper: returns a new connection to the broker
function amqp(): AMQPStreamConnection
{
    // host "rabbit" is the Docker service name, 5672 is the AMQP port, guest/guest is the default login
    return new AMQPStreamConnection('rabbit', 5672, 'guest', 'guest');
}

// helper: declares the exchange, the queue and the binding (safe to call many times)
function setup($ch): void
{
    // exchange "orders", type topic (routes by pattern), passive=false, durable=true (survives restart), auto_delete=false
    $ch->exchange_declare('orders', 'topic', false, true, false);

    // queue "emails", passive=false, durable=true (survives restart), exclusive=false, auto_delete=false
    $ch->queue_declare('emails', false, true, false, false);
    
    // binding: messages whose routing key matches email.* go from exchange "orders" to queue "emails"
    $ch->queue_bind('emails', 'orders', 'email.*');
}
