<?php
// load the connection helper and the setup() function
require __DIR__ . '/common.php';

// optional argument: order number on which to crash AFTER the work is saved but BEFORE the ack
$crashOn = (int) ($argv[1] ?? 0);

// connect to MySQL (host "mysql" is the Docker service, database "lab")
$pdo = new PDO('mysql:host=mysql;dbname=lab', 'root', 'root', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// the table of already processed messages; the PRIMARY KEY on message_id is the idempotency guard
$pdo->exec('CREATE TABLE IF NOT EXISTS processed_messages (message_id VARCHAR(64) PRIMARY KEY, processed_at DATETIME NOT NULL) ENGINE=InnoDB');

// open the RabbitMQ connection and channel
$conn = amqp();
$ch = $conn->channel();
// make sure the exchange, queue and binding exist
setup($ch);
// prefetch 1: one unacked message at a time
$ch->basic_qos(null, 1, null);

// consume from "emails" with manual ack (4th parameter false)
$ch->basic_consume('emails', '', false, false, false, false, function ($msg) use ($pdo, $crashOn) {
    // decode the JSON body
    $data = json_decode($msg->getBody(), true);
    // the unique key of this message, set by the producer
    $id = $msg->get('message_id');
    // mark redelivered messages in the output
    $flag = $msg->isRedelivered() ? ' (REDELIVERED)' : '';
    echo "got $id$flag\n";

    // start a database transaction: the "I did it" record and the work succeed or fail together
    $pdo->beginTransaction();
    try {
        // try to record this message id; a duplicate id throws an exception because of the PRIMARY KEY
        $pdo->prepare('INSERT INTO processed_messages (message_id, processed_at) VALUES (?, NOW())')->execute([$id]);
    } catch (PDOException $e) {
        // duplicate key: we already did this job, so skip the work
        $pdo->rollBack();
        echo "SKIPPED duplicate $id\n";
        // ack anyway, so RabbitMQ stops redelivering it
        $msg->ack();
        return;
    }
    // the "work": pretend to send the email
    echo "sent email to {$data['to']}\n";
    // save the record: from now on this id counts as done
    $pdo->commit();

    // simulated crash after commit and before ack, only the first time
    if ($crashOn === $data['order'] && !$msg->isRedelivered()) {
        echo "CRASH before ack\n";
        exit(1);
    }
    // tell RabbitMQ the message is finished
    $msg->ack();
});

// keep waiting for messages; stop after 8 seconds without any
try {
    while ($ch->is_consuming()) {
        $ch->wait(null, false, 8);
    }
} catch (\PhpAmqpLib\Exception\AMQPTimeoutException $e) {
    echo "idle 8 s, stopping\n";
}
