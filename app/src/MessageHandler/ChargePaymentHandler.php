<?php
namespace App\MessageHandler;

use App\Message\ChargePayment;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ChargePaymentHandler
{
    public function __invoke(ChargePayment $m): void
    {
        // paymentId "bad-*" always fails, "flaky-*" fails until the 3rd try (file counter)
        $f = sys_get_temp_dir() . '/try_' . $m->paymentId;
        $n = (int) @file_get_contents($f) + 1;
        file_put_contents($f, (string) $n);
        if (str_starts_with($m->paymentId, 'bad-') || (str_starts_with($m->paymentId, 'flaky-') && $n < 3)) {
            throw new \RuntimeException("gateway timeout, try $n");
        }
        echo "charged {$m->paymentId} {$m->amount} on try $n\n";
    }
}
