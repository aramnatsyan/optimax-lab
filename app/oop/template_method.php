<?php
// the contract that the rest of the code depends on
interface Notifier
{
    public function send(string $to, string $text): void;
}

// the base class: shared steps in send(), the changing part is abstract
abstract class BaseNotifier implements Notifier
{
    // step 1 and 3 are the same for every channel; step 2 is delegated to the child
    public function send(string $to, string $text): void
    {
        echo "[log] sending to $to\n";      // step 1: shared
        $this->deliver($to, $text);          // step 2: the CHILD's code runs here
        echo "[log] sent to $to\n";          // step 3: shared
    }

    abstract protected function deliver(string $to, string $text): void;
}

class EmailNotifier extends BaseNotifier
{
    protected function deliver(string $to, string $text): void
    {
        echo "  -> EMAIL to $to: $text\n";
    }
}

class SmsNotifier extends BaseNotifier
{
    protected function deliver(string $to, string $text): void
    {
        echo "  -> SMS to $to: $text\n";
    }
}

// a service that depends only on the interface, and receives the notifier from outside (DI)
class OrderService
{
    public function __construct(private Notifier $notifier) {}

    public function shipped(string $to): void
    {
        $this->notifier->send($to, 'Order shipped');
    }
}

// the wiring happens here, in one place
echo "--- with email\n";
(new OrderService(new EmailNotifier()))->shipped('ann@example.com');

echo "--- with sms (OrderService did not change)\n";
(new OrderService(new SmsNotifier()))->shipped('+37455123456');
