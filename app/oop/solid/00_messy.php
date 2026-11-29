<?php
// BEFORE: one class does prices, discounts, payment, database and email.
class OrderProcessor
{
    public function process(array $order, string $discountType, string $gateway): void
    {
        $total = array_sum(array_column($order['items'], 'price'));

        // O is broken: every new discount means editing this if/elseif
        if ($discountType == 'vip')        { $total = $total * 0.9; }
        elseif ($discountType == 'coupon') { $total = $total - 5; }

        // O and D are broken: every new gateway means editing this, and it is hardwired
        if ($gateway == 'cardpay')         { echo "  [cardpay] charging $total\n"; }
        elseif ($gateway == 'cardgate')    { echo "  [cardgate] charging $total\n"; }

        // S is broken: the same class also saves and emails
        echo "  [db] INSERT order\n";
        echo "  [mail] to {$order['email']}: Order received\n";
    }
}

echo "--- messy version\n";
(new OrderProcessor())->process(['email' => 'ann@example.com', 'items' => [['price' => 100]]], 'vip', 'cardpay');
