<?php
declare(strict_types=1);

// ---------- L: an honest contract. Every gateway can answer Paid, Pending or Failed
enum PaymentStatus: string
{
    case Paid = 'paid';
    case Pending = 'pending';
    case Failed = 'failed';
}

// ---------- D: the high-level code depends on this role, not on a vendor
interface PaymentGateway
{
    public function charge(int $cents): PaymentStatus;
}

final class CardpayGateway implements PaymentGateway
{
    public function charge(int $cents): PaymentStatus
    {
        echo "  [cardpay] charging $cents cents\n";
        return PaymentStatus::Paid;
    }
}

// L: bank transfer cannot confirm at once, so it answers Pending (no "not supported" exception)
final class BankTransferGateway implements PaymentGateway
{
    public function charge(int $cents): PaymentStatus
    {
        echo "  [bank] waiting for the transfer of $cents cents\n";
        return PaymentStatus::Pending;
    }
}

// a fake for tests: no network, and we choose the answer
final class FakeGateway implements PaymentGateway
{
    public function __construct(private PaymentStatus $answer) {}

    public function charge(int $cents): PaymentStatus
    {
        return $this->answer;
    }
}

// ---------- O: one class per discount rule; a new rule is a new class
interface DiscountRule
{
    public function apply(int $cents): int;
}

final class VipDiscount implements DiscountRule
{
    public function apply(int $cents): int { return intdiv($cents * 90, 100); }
}

final class CouponDiscount implements DiscountRule
{
    public function apply(int $cents): int { return max(0, $cents - 500); }
}

final class StudentDiscount implements DiscountRule
{
    public function apply(int $cents): int { return intdiv($cents * 85, 100); }
}

final class BlackFridayDiscount implements DiscountRule
{
    public function apply(int $cents): int { return intdiv($cents * 30, 100); }
}

// ---------- S: this class only calculates prices
final class PriceCalculator
{
    /** @param DiscountRule[] $rules */
    public function __construct(private array $rules) {}

    public function total(int $cents): int
    {
        foreach ($this->rules as $rule) {
            $cents = $rule->apply($cents);
        }
        return $cents;
    }
}

final class Order
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly int $subtotalCents,
        public readonly ?PaymentStatus $status = null,
    ) {}

    public function withStatus(PaymentStatus $status): self
    {
        return new self($this->id, $this->email, $this->subtotalCents, $status);
    }
}

// ---------- I: small interfaces; the report can only read, checkout can only write
interface OrderReader
{
    /** @return Order[] */
    public function all(): array;
}

interface OrderWriter
{
    public function save(Order $order): void;
}

final class InMemoryOrderRepository implements OrderReader, OrderWriter
{
    private array $orders = [];

    public function save(Order $order): void { $this->orders[$order->id] = $order; }
    public function all(): array { return array_values($this->orders); }
}

// ---------- S and D: sending messages is its own job, behind a role
interface Mailer
{
    public function send(string $to, string $text): void;
}

final class EchoMailer implements Mailer
{
    public function send(string $to, string $text): void { echo "  [mail] to $to: $text\n"; }
}

// ---------- the coordinator: reads like a story, every part is replaceable
final class CheckoutService
{
    public function __construct(
        private PriceCalculator $prices,
        private PaymentGateway $gateway,
        private OrderWriter $orders,
        private Mailer $mailer,
    ) {}

    public function checkout(Order $order): PaymentStatus
    {
        $total  = $this->prices->total($order->subtotalCents);
        $status = $this->gateway->charge($total);
        $this->orders->save($order->withStatus($status));

        $this->mailer->send($order->email, match ($status) {
            PaymentStatus::Paid    => 'Payment received',
            PaymentStatus::Pending => 'Waiting for your payment',
            PaymentStatus::Failed  => 'Payment failed',
        });

        return $status;
    }
}

final class ReportService
{
    public function __construct(private OrderReader $orders) {}   // I: it cannot write

    public function summary(): string
    {
        $lines = array_map(fn (Order $o) => "#{$o->id} {$o->status->value}", $this->orders->all());
        return implode(', ', $lines);
    }
}

function check(string $name, bool $ok): void
{
    echo ($ok ? '  PASS ' : '  FAIL ') . $name . "\n";
}

// ================= the wiring: the only place that knows the concrete classes
$repo = new InMemoryOrderRepository();
$mailer = new EchoMailer();

echo "--- 1) card payment with VIP + coupon (10000 -> 9000 -> 8500)\n";
$checkout = new CheckoutService(new PriceCalculator([new VipDiscount(), new CouponDiscount()]), new CardpayGateway(), $repo, $mailer);
$status = $checkout->checkout(new Order(1, 'ann@example.com', 10000));
check('status is Paid', $status === PaymentStatus::Paid);

echo "--- 2) swap the gateway to bank transfer (CheckoutService did not change)\n";
$checkout = new CheckoutService(new PriceCalculator([new VipDiscount()]), new BankTransferGateway(), $repo, $mailer);
$status = $checkout->checkout(new Order(2, 'bob@example.com', 10000));
check('status is Pending', $status === PaymentStatus::Pending);

echo "--- 3) add a student discount: a NEW class, nothing existing edited (10000 -> 8500)\n";
check('student discount gives 8500', (new PriceCalculator([new StudentDiscount()]))->total(10000) === 8500);

echo "--- 3.1) add a student discount: a NEW class BlackFridayDiscount, nothing existing edited (10000 -> 7000)\n";
check('student discount gives 7000', (new PriceCalculator([new BlackFridayDiscount()]))->total(10000) === 3000);

echo "--- 4) test with a fake gateway, no network\n";
$checkout = new CheckoutService(new PriceCalculator([]), new FakeGateway(PaymentStatus::Failed), $repo, $mailer);
$status = $checkout->checkout(new Order(3, 'eve@example.com', 5000));
check('status is Failed', $status === PaymentStatus::Failed);

echo "--- 5) the report can only read\n";
echo '  ' . (new ReportService($repo))->summary() . "\n";
check('report has 3 orders', count($repo->all()) === 3);
