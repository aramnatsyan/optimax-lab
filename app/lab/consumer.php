<?php
// load the connection helper and the setup() function
require __DIR__ . '/common.php';

// optional argument: the order number on which to simulate a crash (0 = never crash)
$crashOn = (int) ($argv[1] ?? 0);

// open the connection to RabbitMQ
$conn = amqp();

// open a channel
$ch = $conn->channel();

// make sure the exchange, queue and binding exist
setup($ch);

// prefetch 1: the broker gives this worker only 1 unacked message at a time (fair, no hoarding)
$ch->basic_qos(null, 1, null);

// start consuming from queue "emails"; the 4th parameter false = manual ack (message stays until we ack)
$ch->basic_consume('emails', '', false, false, false, false, function ($msg) use ($crashOn) {
    
    // turn the JSON body back into a PHP array
    $data = json_decode($msg->getBody(), true);

    // RabbitMQ marks a message "redelivered" if it was delivered before but never acked
    $flag = $msg->isRedelivered() ? ' (REDELIVERED)' : '';

    // print which order we received
    echo "got order {$data['order']}{$flag}\n";

    // simulate work that takes 0.3 s
    usleep(300000);

    // simulated crash: only on the chosen order and only the first time (not when redelivered)
    if ($crashOn === $data['order'] && !$msg->isRedelivered()) {
        // tell the terminal what happens
        echo "CRASH before ack\n";
        // stop the whole process without acking: RabbitMQ will redeliver this message
        exit(1);
    }
    // the "work": pretend to send the email
    echo "sent email to {$data['to']}\n";

    // ack: tell RabbitMQ the job is done, so it can delete the message from the queue
    $msg->ack();
});

// keep the worker alive and waiting for messages
try {
    // loop while the channel still has an active consumer
    while ($ch->is_consuming()) {
        // wait for the next message; give up after 8 seconds without any
        $ch->wait(null, false, 8);
    }
} catch (\PhpAmqpLib\Exception\AMQPTimeoutException $e) {
    // no message for 8 seconds: stop the worker so the script ends
    echo "idle 8 s, stopping\n";
}
