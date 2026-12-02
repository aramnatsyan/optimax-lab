<?php
namespace App\Domain;

final class Money
{
    public function __construct(public readonly int $cents, public readonly string $cur) {}
    public function add(Money $o): Money { return new Money($this->cents + $o->cents, $this->cur); }
    public function equals(Money $o): bool { return $this->cents === $o->cents && $this->cur === $o->cur; }
}
