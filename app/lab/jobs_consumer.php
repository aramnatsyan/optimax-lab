<?php
// load the helpers
require __DIR__ . '/jobs_common.php';

use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

// maximum number of retries before a job goes to the dead queue
const MAX_RETRIES = 3;

// connect, create queues, fair dispatch
$conn = amqp();
$ch = $conn->channel();
setupJobs($ch);
$ch->basic_qos(null, 1, null);

// start time for the printed timeline
$t0 = microtime(true);

// consume "jobs" with manual ack
$ch->basic_consume('jobs', '', false, false, false, false, function ($msg) use ($ch, $t0) {

    // which job, and which attempt is this (0 = first try)
    $id = json_decode($msg->getBody(), true)['id'];
    $attempt = $msg->get('application_headers')->getNativeData()['attempt'] ?? 0;

    // seconds since start
    $at = number_format(microtime(true) - $t0, 1);

    // decide if the job fails: bad always, flaky until its third try
    $fails = str_starts_with($id, 'bad') || (str_starts_with($id, 'flaky') && $attempt < 2);

    if (!$fails) {

        // success: do the work and finish
        echo "[$at s] $id attempt $attempt: OK\n";

    } elseif ($attempt < MAX_RETRIES) {

        // failure with retries left: copy the job to the retry queue with attempt + 1
        echo "[$at s] $id attempt $attempt: FAILED, retry in 3 s\n";
        $retry = new AMQPMessage($msg->getBody(), [
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
            'application_headers' => new AMQPTable(['attempt' => $attempt + 1]),
        ]);
        $ch->basic_publish($retry, '', 'jobs.retry');
    } else {
        
        // failure and no retries left: park the job in the dead queue
        echo "[$at s] $id attempt $attempt: FAILED, giving up -> jobs.dead\n";
        $ch->basic_publish(new AMQPMessage($msg->getBody(), ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]), '', 'jobs.dead');
    }
    // in every case the original delivery is finished, so ack it (retries are new messages)
    $msg->ack();
});

// wait for messages, stop after 15 s without any
try {
    while ($ch->is_consuming()) {
        $ch->wait(null, false, 15);
    }
} catch (\PhpAmqpLib\Exception\AMQPTimeoutException $e) {
    echo "idle 15 s, stopping\n";
}
