<?php

namespace App\Security;

use App\Repository\MerchantRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class ApiKeyAuthenticator extends AbstractAuthenticator
{
    public const HEADER_NAME = 'X-Api-Key';

    public function __construct(
        private readonly MerchantRepository $merchantRepository,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has(self::HEADER_NAME);
    }

    public function authenticate(Request $request): Passport
    {
        $apiKey = trim((string) $request->headers->get(self::HEADER_NAME));

        if ('' === $apiKey) {
            throw new CustomUserMessageAuthenticationException('API key is missing.');
        }

        return new SelfValidatingPassport(
            new UserBadge($apiKey, function (string $apiKey) {
                $merchant = $this->merchantRepository->findOneByApiKey($apiKey);

                if (null === $merchant) {
                    throw new CustomUserMessageAuthenticationException('Invalid API key.');
                }

                return $merchant;
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse(
            ['error' => strtr($exception->getMessageKey(), $exception->getMessageData())],
            Response::HTTP_UNAUTHORIZED
        );
    }
}
