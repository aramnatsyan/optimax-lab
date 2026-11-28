<?php
// load the connection helper and setup()
require __DIR__ . '/common.php';

// worker name (A, B, ...) and prefetch size come from the command line
$name = $argv[1] ?? 'A';
$prefetch = (int) ($argv[2] ?? 1);

// open connection and channel, make sure the queue exists
$conn = amqp();
$ch = $conn->channel();
setup($ch);
// prefetch: how many unacked messages the broker may give this worker at once
$ch->basic_qos(null, $prefetch, null);

// start time, to print how many seconds each step happens after the start
$t0 = microtime(true);
// consume with manual ack
$ch->basic_consume('emails', '', false, false, false, false, function ($msg) use ($name, $t0) {
    // read the order number from the JSON body
    $order = json_decode($msg->getBody(), true)['order'];
    // order 1 is a slow job (6 s), all other jobs are fast (1 s)
    $seconds = $order === 1 ? 6 : 1;
    // seconds since start, one decimal
    $at = number_format(microtime(true) - $t0, 1);
    echo "[$at s] worker $name starts order $order ($seconds s)\n";
    // do the "work"
    sleep($seconds);
    // tell the broker the job is finished
    $msg->ack();
});

// wait for messages, stop after 12 s without any
try {
    while ($ch->is_consuming()) {
        $ch->wait(null, false, 12);
    }
} catch (\PhpAmqpLib\Exception\AMQPTimeoutException $e) {
    echo "worker $name idle, stopping\n";
}
