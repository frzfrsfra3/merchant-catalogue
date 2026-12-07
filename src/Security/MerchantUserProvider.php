<?php

namespace App\Security;

use App\Entity\Merchant;
use App\Repository\MerchantRepository;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @implements UserProviderInterface<Merchant>
 */
class MerchantUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly MerchantRepository $merchantRepository,
    ) {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        $merchant = $this->merchantRepository->findOneByApiKey($identifier);

        if (null === $merchant) {
            throw new UserNotFoundException(sprintf('Merchant with API key "%s" not found.', $identifier));
        }

        return $merchant;
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof Merchant) {
            throw new UserNotFoundException(sprintf('Unsupported user class "%s".', $user::class));
        }

        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return Merchant::class === $class || is_subclass_of($class, Merchant::class);
    }
}
