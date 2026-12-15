<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Refuses a request when the same person sent too many of them.
 */
final readonly class SubmissionLimiter
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    /**
     * @param string|null $key who sends the request, by default their IP address
     *
     * @throws TooManyRequestsHttpException
     */
    public function check(RateLimiterFactoryInterface $limiter, ?string $key = null): void
    {
        $key ??= $this->requestStack->getCurrentRequest()?->getClientIp() ?? 'unknown';
        if (!$limiter->create($key)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException(message: 'Trop de tentatives. Réessayez plus tard.');
        }
    }
}
