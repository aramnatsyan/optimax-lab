<?php
namespace App\Domain;

final class Order
{
    private array $lines = [];
    private array $events = [];
    private string $status = 'new';
    public function __construct(public readonly int $id) {}
    public function addLine(string $sku, int $qty, Money $price): void
    {
        if ($this->status !== 'new') throw new \DomainException("cannot add a line to a {$this->status} order");
        if ($qty < 1) throw new \DomainException('qty must be >= 1');
        $this->lines[] = [$sku, $qty, $price];
    }
    public function total(): Money
    {
        $t = new Money(0, 'EUR');
        foreach ($this->lines as [, $qty, $price]) $t = $t->add(new Money($price->cents * $qty, $price->cur));
        return $t;
    }
    public function pay(): void
    {
        if (!$this->lines) throw new \DomainException('empty order');
        if ($this->status === 'paid') return;
        $this->status = 'paid';
        $this->events[] = "OrderPaid({$this->id})";
    }
    public function pullEvents(): array { $e = $this->events; $this->events = []; return $e; }
}
