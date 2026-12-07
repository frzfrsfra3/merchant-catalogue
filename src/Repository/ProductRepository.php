<?php

namespace App\Repository;

use App\Entity\Merchant;
use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * @return array{items: list<array{product: Product, totalStock: int}>, total: int, page: int, limit: int}
     */
    public function findPaginatedForMerchant(Merchant $merchant, int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = min(100, max(1, $limit));

        $total = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.merchant = :merchant')
            ->setParameter('merchant', $merchant)
            ->getQuery()
            ->getSingleScalarResult();

        /** @var list<Product> $products */
        $products = $this->createQueryBuilder('p')
            ->leftJoin('p.stocks', 's')
            ->addSelect('s')
            ->andWhere('p.merchant = :merchant')
            ->setParameter('merchant', $merchant)
            ->orderBy('p.name', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($products as $product) {
            $items[] = [
                'product' => $product,
                'totalStock' => $product->getTotalStock(),
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    public function findOneBySkuForMerchant(string $sku, Merchant $merchant): ?Product
    {
        return $this->findOneBy([
            'sku' => $sku,
            'merchant' => $merchant,
        ]);
    }
}
