<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Ends the session of the browser. JavaScript cannot delete an HttpOnly cookie, so the API does it.
 */
final class LogoutController
{
    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function __invoke(#[Autowire('%env(bool:COOKIE_SECURE)%')] bool $secure): Response
    {
        $response = new Response(status: Response::HTTP_NO_CONTENT);
        $response->headers->clearCookie('BEARER', '/api', null, $secure, true, Cookie::SAMESITE_STRICT);

        return $response;
    }
}
