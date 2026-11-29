<?php
// load the helpers
require __DIR__ . '/jobs_common.php';

use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

// connect and create the queues
$conn = amqp();
$ch = $conn->channel();
setupJobs($ch);

// three jobs: ok always works, flaky fails twice then works, bad always fails
foreach (['ok-1', 'flaky-1', 'bad-1'] as $id) {
    
    // persistent message with a header "attempt" = 0 (first try)
    $msg = new AMQPMessage(json_encode(['id' => $id]), [
        'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        'application_headers' => new AMQPTable(['attempt' => 0]),
    ]);
    // default exchange (''), routing key = queue name: goes straight to "jobs"
    $ch->basic_publish($msg, '', 'jobs');
    echo "published $id\n";
}
// clean shutdown
$ch->close();
$conn->close();
