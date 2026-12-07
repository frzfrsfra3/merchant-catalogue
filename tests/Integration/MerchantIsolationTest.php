<?php

namespace App\Tests\Integration;

use App\Entity\Merchant;
use App\Entity\Product;
use App\Entity\Stock;
use App\Tests\ApiTestCase;

/**
 * Integration test against a real PostgreSQL database.
 * Proves that a merchant cannot list or mutate another merchant's catalogue data.
 */
class MerchantIsolationTest extends ApiTestCase
{
    private const MERCHANT_A_KEY = 'test-key-merchant-a';
    private const MERCHANT_B_KEY = 'test-key-merchant-b';

    private Merchant $merchantA;
    private Merchant $merchantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantA = new Merchant('Merchant A', self::MERCHANT_A_KEY);
        $this->merchantB = new Merchant('Merchant B', self::MERCHANT_B_KEY);

        $productA = new Product($this->merchantA, 'SHARED-LOOKING-SKU', 'Merchant A Widget', '20.00', '18.00');
        $productB = new Product($this->merchantB, 'SHARED-LOOKING-SKU', 'Merchant B Widget', '30.00', '27.00');

        $this->entityManager->persist($this->merchantA);
        $this->entityManager->persist($this->merchantB);
        $this->entityManager->persist($productA);
        $this->entityManager->persist($productB);
        $this->entityManager->persist(new Stock($productA, 'WH-A', 10));
        $this->entityManager->persist(new Stock($productB, 'WH-B', 99));
        $this->entityManager->flush();
    }

    public function testMerchantOnlySeesOwnProducts(): void
    {
        $this->jsonRequest('GET', '/api/products', apiKey: self::MERCHANT_A_KEY);

        self::assertResponseIsSuccessful();
        $body = $this->decodeResponse();

        self::assertCount(1, $body['data']);
        self::assertSame('SHARED-LOOKING-SKU', $body['data'][0]['sku']);
        self::assertSame('Merchant A Widget', $body['data'][0]['name']);
        self::assertSame(10, $body['data'][0]['totalStock']);
        self::assertSame('20.00', $body['data'][0]['regularPrice']);
    }

    public function testMerchantCannotUpdateAnotherMerchantsStock(): void
    {
        // Merchant A attempts to change Merchant B's stock for the same SKU string.
        $this->jsonRequest(
            'PATCH',
            '/api/products/SHARED-LOOKING-SKU/stock',
            [
                'warehouseCode' => 'WH-B',
                'quantity' => 1,
            ],
            self::MERCHANT_A_KEY,
        );

        // Isolation: A only resolves its own product. WH-B does not exist on A's product,
        // so the update creates/updates A's warehouse row — never B's stock.
        // Using B's warehouse on A's product should not touch Merchant B.
        self::assertResponseIsSuccessful();

        $stockB = $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(Stock::class, 's')
            ->join('s.product', 'p')
            ->andWhere('p.merchant = :merchant')
            ->andWhere('p.sku = :sku')
            ->andWhere('s.warehouseCode = :warehouse')
            ->setParameter('merchant', $this->merchantB)
            ->setParameter('sku', 'SHARED-LOOKING-SKU')
            ->setParameter('warehouse', 'WH-B')
            ->getQuery()
            ->getSingleResult();

        self::assertSame(99, $stockB->getQuantity(), 'Merchant B stock must remain unchanged');

        // Explicit denial path: Merchant A must get 404 for a SKU that only B owns.
        $onlyB = new Product($this->merchantB, 'ONLY-B-SKU', 'Secret Bolt', '5.00', '4.00');
        $this->entityManager->persist($onlyB);
        $this->entityManager->persist(new Stock($onlyB, 'WH-B', 50));
        $this->entityManager->flush();

        $this->jsonRequest(
            'PATCH',
            '/api/products/ONLY-B-SKU/stock',
            [
                'warehouseCode' => 'WH-B',
                'quantity' => 1,
            ],
            self::MERCHANT_A_KEY,
        );

        self::assertResponseStatusCodeSame(404);
        self::assertStringContainsString('not found for this merchant', $this->decodeResponse()['error']);

        $this->entityManager->clear();
        $untouched = $this->entityManager->createQueryBuilder()
            ->select('s.quantity')
            ->from(Stock::class, 's')
            ->join('s.product', 'p')
            ->andWhere('p.sku = :sku')
            ->andWhere('p.merchant = :merchant')
            ->setParameter('sku', 'ONLY-B-SKU')
            ->setParameter('merchant', $this->merchantB)
            ->getQuery()
            ->getSingleScalarResult();

        self::assertSame(50, (int) $untouched);
    }

    public function testMissingApiKeyIsRejected(): void
    {
        $this->jsonRequest('GET', '/api/products');

        self::assertResponseStatusCodeSame(401);
    }

    public function testInvalidApiKeyIsRejected(): void
    {
        $this->jsonRequest('GET', '/api/products', apiKey: 'definitely-not-a-real-key');

        self::assertResponseStatusCodeSame(401);
    }
}
