<?php

declare(strict_types=1);

namespace App\Security;

use Lexik\Bundle\JWTAuthenticationBundle\Security\Authenticator\JWTAuthenticator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Treats the owner of an invalid session (expired, banned, signed with old keys) as a visitor.
 *
 * The default behaviour answers 401 everywhere, so even the shop and the login form are blocked.
 * The protected addresses stay closed: the access control refuses visitors.
 */
final class SessionAuthenticator extends JWTAuthenticator
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return null;
    }
}
