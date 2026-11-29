<?php
abstract class BaseNotifier
{
    abstract protected function deliver(string $text): void;
}

// this child does NOT write deliver(), and it is not marked abstract
// PHP stops at load time with a fatal error, before any line runs
class BrokenNotifier extends BaseNotifier
{
}

echo "this line is never reached\n";
