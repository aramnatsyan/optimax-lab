<?php
// reuse the connection helper
require __DIR__ . '/common.php';

// import the type used for queue arguments
use PhpAmqpLib\Wire\AMQPTable;

// declare the three queues of the retry pattern
function setupJobs($ch): void
{
    // main queue: workers read jobs from here
    $ch->queue_declare('jobs', false, true, false, false);
    
    // retry queue: nobody reads it; a message waits 3 s (x-message-ttl), then RabbitMQ moves it back to "jobs"
    $ch->queue_declare('jobs.retry', false, true, false, false, false, new AMQPTable([
        'x-message-ttl' => 3000,            // wait 3 seconds
        'x-dead-letter-exchange' => '',      // when the TTL ends, send to the default exchange...
        'x-dead-letter-routing-key' => 'jobs', // ...with routing key "jobs", i.e. back to the main queue
    ]));
    
    // dead queue: jobs that failed too many times stay here for a human to look at
    $ch->queue_declare('jobs.dead', false, true, false, false);
}
