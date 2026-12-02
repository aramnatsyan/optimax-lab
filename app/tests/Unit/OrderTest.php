<?php
namespace App\Tests\Unit;

use App\Domain\{Money, Order};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    public function testTotalIsSumOfLines(): void
    {
        $o = new Order(1);
        $o->addLine('book', 2, new Money(1500, 'EUR'));
        $o->addLine('pen', 1, new Money(200, 'EUR'));
        self::assertTrue($o->total()->equals(new Money(3200, 'EUR')));
    }

    public function testPaidOrderRefusesNewLines(): void
    {
        $o = new Order(1);
        $o->addLine('book', 1, new Money(100, 'EUR'));
        $o->pay();
        $this->expectException(\DomainException::class);
        $o->addLine('pen', 1, new Money(100, 'EUR'));
    }

    public function testPayTwiceRaisesOneEvent(): void
    {
        $o = new Order(7);
        $o->addLine('book', 1, new Money(100, 'EUR'));
        $o->pay(); $o->pay();
        self::assertSame(['OrderPaid(7)'], $o->pullEvents());
    }

    #[DataProvider('badQty')]
    public function testRejectsBadQuantity(int $qty): void
    {
        $this->expectException(\DomainException::class);
        (new Order(1))->addLine('x', $qty, new Money(100, 'EUR'));
    }

    public static function badQty(): iterable { yield 'zero' => [0]; yield 'negative' => [-3]; }
}
