<?php

namespace App\Service;

use App\Entity\Merchant;
use App\Entity\Product;
use App\Entity\Stock;
use App\Repository\ProductRepository;
use App\Repository\StockRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class StockUpdater
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly StockRepository $stockRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array{sku: string, warehouseCode: string, quantity: int, totalStock: int}
     */
    public function update(Merchant $merchant, string $sku, string $warehouseCode, int $quantity): array
    {
        $product = $this->productRepository->findOneBySkuForMerchant($sku, $merchant);

        if (null === $product) {
            throw new NotFoundHttpException(sprintf('Product with SKU "%s" was not found for this merchant.', $sku));
        }

        $stock = $this->stockRepository->findOneByProductAndWarehouse($product, $warehouseCode);

        if (null === $stock) {
            $stock = new Stock($product, $warehouseCode, $quantity);
            $this->entityManager->persist($stock);
        } else {
            $stock->setQuantity($quantity);
        }

        $this->entityManager->flush();

        // Refresh total after flush without relying on stale collection state
        $this->entityManager->refresh($product);

        return [
            'sku' => $product->getSku(),
            'warehouseCode' => $stock->getWarehouseCode(),
            'quantity' => $stock->getQuantity(),
            'totalStock' => $product->getTotalStock(),
        ];
    }
}
