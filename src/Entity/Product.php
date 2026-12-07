<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'product')]
#[ORM\UniqueConstraint(name: 'uniq_merchant_sku', columns: ['merchant_id', 'sku'])]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private Merchant $merchant;

    #[ORM\Column(length: 64)]
    private string $sku;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(name: 'regular_price', type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $regularPrice;

    #[ORM\Column(name: 'member_price', type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $memberPrice;

    /** @var Collection<int, Stock> */
    #[ORM\OneToMany(targetEntity: Stock::class, mappedBy: 'product', orphanRemoval: true, cascade: ['persist'])]
    private Collection $stocks;

    public function __construct(
        Merchant $merchant,
        string $sku,
        string $name,
        string $regularPrice,
        string $memberPrice,
    ) {
        $this->merchant = $merchant;
        $this->sku = $sku;
        $this->name = $name;
        $this->regularPrice = $regularPrice;
        $this->memberPrice = $memberPrice;
        $this->stocks = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMerchant(): Merchant
    {
        return $this->merchant;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): static
    {
        $this->sku = $sku;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getRegularPrice(): string
    {
        return $this->regularPrice;
    }

    public function setRegularPrice(string $regularPrice): static
    {
        $this->regularPrice = $regularPrice;

        return $this;
    }

    public function getMemberPrice(): string
    {
        return $this->memberPrice;
    }

    public function setMemberPrice(string $memberPrice): static
    {
        $this->memberPrice = $memberPrice;

        return $this;
    }

    /** @return Collection<int, Stock> */
    public function getStocks(): Collection
    {
        return $this->stocks;
    }

    public function addStock(Stock $stock): static
    {
        if (!$this->stocks->contains($stock)) {
            $this->stocks->add($stock);
        }

        return $this;
    }

    public function getTotalStock(): int
    {
        $total = 0;
        foreach ($this->stocks as $stock) {
            $total += $stock->getQuantity();
        }

        return $total;
    }
}
