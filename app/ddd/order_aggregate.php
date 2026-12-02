<?php
final class Money { // value object: immutable, no id
    public function __construct(public readonly int $cents, public readonly string $cur) {}
    public function add(Money $o): Money { return new Money($this->cents + $o->cents, $this->cur); }
    public function equals(Money $o): bool { return $this->cents === $o->cents && $this->cur === $o->cur; }
}
final class OrderLine { public function __construct(public readonly string $sku, public readonly int $qty, public readonly Money $price) {} }

final class Order { // aggregate root: outsiders go through it
    private array $lines = [];
    private array $events = [];
    private string $status = 'new';
    public function __construct(public readonly int $id) {}
    public function addLine(string $sku, int $qty, Money $price): void {
        if ($this->status !== 'new') throw new DomainException("cannot add a line to a {$this->status} order");
        if ($qty < 1) throw new DomainException('qty must be >= 1');
        $this->lines[] = new OrderLine($sku, $qty, $price);
    }
    public function total(): Money {
        $t = new Money(0, 'EUR');
        foreach ($this->lines as $l) $t = $t->add(new Money($l->price->cents * $l->qty, $l->price->cur));
        return $t;
    }
    public function pay(): void {
        if (!$this->lines) throw new DomainException('empty order');
        if ($this->status === 'paid') return; // idempotent
        $this->status = 'paid';
        $this->events[] = "OrderPaid(id={$this->id}, total={$this->total()->cents})";
    }
    public function pullEvents(): array { $e = $this->events; $this->events = []; return $e; }
}

$a = new Money(100, 'EUR'); $b = new Money(100, 'EUR');
echo "Money equal by value: ", var_export($a->equals($b), true), PHP_EOL;
$o = new Order(42);
$o->addLine('book', 2, new Money(1500, 'EUR'));
$o->addLine('pen', 1, new Money(200, 'EUR'));
echo "total: ", $o->total()->cents, " cents\n";
$o->pay(); $o->pay();
echo "events: ", implode(', ', $o->pullEvents()), "\n";
echo "events after pull: ", count($o->pullEvents()), "\n";
try { $o->addLine('mug', 1, new Money(500, 'EUR')); } catch (DomainException $e) { echo "REFUSED: ", $e->getMessage(), "\n"; }
