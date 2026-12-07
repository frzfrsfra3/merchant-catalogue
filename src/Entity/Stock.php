<?php

namespace App\Entity;

use App\Repository\StockRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StockRepository::class)]
#[ORM\Table(name: 'stock')]
#[ORM\UniqueConstraint(name: 'uniq_product_warehouse', columns: ['product_id', 'warehouse_code'])]
class Stock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'stocks')]
    #[ORM\JoinColumn(nullable: false)]
    private Product $product;

    #[ORM\Column(name: 'warehouse_code', length: 64)]
    private string $warehouseCode;

    #[ORM\Column]
    private int $quantity = 0;

    public function __construct(Product $product, string $warehouseCode, int $quantity = 0)
    {
        $this->product = $product;
        $this->warehouseCode = $warehouseCode;
        $this->quantity = $quantity;
        $product->addStock($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getWarehouseCode(): string
    {
        return $this->warehouseCode;
    }

    public function setWarehouseCode(string $warehouseCode): static
    {
        $this->warehouseCode = $warehouseCode;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }
}
