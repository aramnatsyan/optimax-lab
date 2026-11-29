<?php
// an abstract class: a half-built blueprint with one method that has no body
abstract class BaseNotifier
{
    // abstract method: no body, every complete child MUST write it
    abstract protected function deliver(string $text): void;
}

// a complete child: it writes deliver(), so it can be instantiated
class EmailNotifier extends BaseNotifier
{
    protected function deliver(string $text): void
    {
        echo "email: $text\n";
    }
}

// 1) try to create the abstract class itself
try {
    new BaseNotifier();
} catch (Error $e) {
    // PHP refuses: abstract classes cannot be instantiated
    echo "1) new BaseNotifier()  -> ERROR: " . $e->getMessage() . "\n";
}

// 2) create the complete child
$n = new EmailNotifier();
echo "2) new EmailNotifier()  -> OK, object of class " . get_class($n) . "\n";

// 3) the child is also an instance of its parent type
echo "3) is a BaseNotifier?   -> " . ($n instanceof BaseNotifier ? 'yes' : 'no') . "\n";
