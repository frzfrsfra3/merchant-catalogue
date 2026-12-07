<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateStockRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 64)]
        public readonly string $warehouseCode = '',

        #[Assert\NotNull]
        #[Assert\PositiveOrZero]
        public readonly ?int $quantity = null,
    ) {
    }
}
