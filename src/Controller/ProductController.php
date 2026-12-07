<?php

namespace App\Controller;

use App\Dto\UpdateStockRequest;
use App\Entity\Merchant;
use App\Repository\ProductRepository;
use App\Service\StockUpdater;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/products')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly StockUpdater $stockUpdater,
    ) {
    }

    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function list(Request $request, #[CurrentUser] Merchant $merchant): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = $request->query->getInt('limit', 20);

        $result = $this->productRepository->findPaginatedForMerchant($merchant, $page, $limit);

        $data = array_map(static function (array $item): array {
            $product = $item['product'];

            return [
                'sku' => $product->getSku(),
                'name' => $product->getName(),
                'regularPrice' => $product->getRegularPrice(),
                'memberPrice' => $product->getMemberPrice(),
                'totalStock' => $item['totalStock'],
            ];
        }, $result['items']);

        return $this->json([
            'data' => $data,
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'pages' => (int) ceil($result['total'] / $result['limit']),
            ],
        ]);
    }

    #[Route('/{sku}/stock', name: 'api_products_update_stock', methods: ['PATCH'])]
    public function updateStock(
        string $sku,
        #[MapRequestPayload] UpdateStockRequest $payload,
        #[CurrentUser] Merchant $merchant,
    ): JsonResponse {
        $result = $this->stockUpdater->update(
            $merchant,
            $sku,
            $payload->warehouseCode,
            (int) $payload->quantity,
        );

        return $this->json($result, Response::HTTP_OK);
    }
}
