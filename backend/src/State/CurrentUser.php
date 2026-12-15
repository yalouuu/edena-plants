<?php

declare(strict_types=1);

namespace App\State;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Gives the account of the person who sent the request, with the right type.
 */
final readonly class CurrentUser
{
    public function __construct(private Security $security)
    {
    }

    public function get(): User
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user : throw new AccessDeniedException();
    }
}
