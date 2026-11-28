<?php
// load the connection helper and the setup() function
require __DIR__ . '/common.php';

// import the class that represents one message
use PhpAmqpLib\Message\AMQPMessage;

// open the connection to RabbitMQ
$conn = amqp();

// open a channel (a lightweight lane inside the connection; work happens on channels)
$ch = $conn->channel();

// make sure the exchange, queue and binding exist
setup($ch);

// turn on publisher confirms: the broker will tell us it really stored each message
$ch->confirm_select();

// how many messages to send: first command-line argument, default 5
$n = (int) ($argv[1] ?? 5);

// second argument "transient" sends NON-persistent messages (lost on a broker restart)
$transient = ($argv[2] ?? '') === 'transient';

// loop: create and send one message per order number
for ($i = 1; $i <= $n; $i++) {

    // the message body: a small JSON note with the order number and the email address
    $body = json_encode(['order' => $i, 'to' => "user$i@example.com"]);

    // wrap the body in a message; delivery_mode 2 = persistent (survives a restart); message_id = unique key used for idempotency
    $msg = new AMQPMessage($body, ['delivery_mode' => $transient ? AMQPMessage::DELIVERY_MODE_NON_PERSISTENT : AMQPMessage::DELIVERY_MODE_PERSISTENT, 'message_id' => "order-$i"]);

    // publish to exchange "orders" with routing key "email.send" (matches the binding email.*)
    $ch->basic_publish($msg, 'orders', 'email.send');

    // wait until the broker confirms it stored the message (this is the publisher confirm)
    $ch->wait_for_pending_acks();

    // print progress in the terminal
    echo "published order $i" . ($transient ? " (transient)" : " (persistent)") . "\n";
}

// close the channel, then the connection (clean shutdown)
$ch->close();
$conn->close();
