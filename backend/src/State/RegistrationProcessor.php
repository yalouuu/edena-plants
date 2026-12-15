<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\ValidatorInterface;
use App\Dto\RegistrationInput;
use App\Entity\Role;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Creates a customer account from the registration form.
 *
 * @implements ProcessorInterface<RegistrationInput, User>
 */
final readonly class RegistrationProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private RequestStack $requestStack,
        #[Target('registration.limiter')]
        private RateLimiterFactoryInterface $registrationLimiter,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): User
    {
        $clientIp = $this->requestStack->getCurrentRequest()?->getClientIp() ?? 'unknown';
        if (!$this->registrationLimiter->create($clientIp)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException(message: 'Trop de tentatives. Réessayez plus tard.');
        }

        $role = $this->entityManager->getRepository(Role::class)->findOneBy(['code' => Role::CUSTOMER])
            ?? throw new \LogicException('The customer role is missing: run the migrations.');

        $email = mb_strtolower($data->email);
        if ('' === $email) {
            throw new \LogicException('The email is validated before this processor.');
        }

        $user = new User($email, $data->firstName, $data->lastName, $role);
        $user->setPassword($this->passwordHasher->hashPassword($user, $data->password));
        // The input is already valid: this second check finds an email that is already used.
        $this->validator->validate($user);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
