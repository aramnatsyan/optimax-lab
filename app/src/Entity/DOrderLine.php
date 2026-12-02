<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'd_order_lines')]
class DOrderLine
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'lines')] #[ORM\JoinColumn(nullable: false)] private DOrder $order,
        #[ORM\Column(length: 50)] private string $sku,
        #[ORM\Column] private int $qty,
    ) {}
    public function getSku(): string { return $this->sku; }
}
