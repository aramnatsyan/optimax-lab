<?php
namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'd_orders')]
class DOrder
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;
    #[ORM\Column(length: 20)]
    private string $status = 'new';
    #[ORM\OneToMany(targetEntity: DOrderLine::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lines;

    public function __construct() { $this->lines = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getStatus(): string { return $this->status; }
    public function pay(): void { $this->status = 'paid'; }
    public function addLine(string $sku, int $qty): void { $this->lines->add(new DOrderLine($this, $sku, $qty)); }
    public function getLines(): Collection { return $this->lines; }
}
