<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\AddressInput;
use App\Entity\Address;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Creates or replaces an address of the current customer.
 *
 * @implements ProcessorInterface<AddressInput, Address>
 */
final readonly class AddressProcessor implements ProcessorInterface
{
    private const int MAX_ADDRESSES = 10;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CurrentUser $currentUser,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Address
    {
        // Already loaded by API Platform, and limited to the owner by OwnedByUserExtension.
        $address = $context['previous_data'] ?? null;
        $address = $address instanceof Address
            ? $this->entityManager->getReference(Address::class, $address->getId())
            : $this->create($data);
        \assert($address instanceof Address);

        $address->setStreet($data->street);
        $address->setPostalCode($data->postalCode);
        $address->setCity($data->city);
        $address->setCountry($data->country);
        $this->entityManager->flush();

        return $address;
    }

    private function create(AddressInput $data): Address
    {
        $user = $this->currentUser->get();
        if ($user->getAddresses()->count() >= self::MAX_ADDRESSES) {
            throw new UnprocessableEntityHttpException('Vous avez atteint la limite de 10 adresses.');
        }
        $address = new Address($user, $data->street, $data->postalCode, $data->city, $data->country);
        $this->entityManager->persist($address);

        return $address;
    }
}
