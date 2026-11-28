<?php
namespace App\Message;

final class ChargePayment
{
    public function __construct(public readonly string $paymentId, public readonly int $amount) {}
}
