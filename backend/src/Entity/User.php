<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use App\Dto\AccountDeletionInput;
use App\Dto\PasswordChangeInput;
use App\Dto\RegistrationInput;
use App\State\AccountDeletionProcessor;
use App\State\BanProcessor;
use App\State\CurrentUserProvider;
use App\State\PasswordChangeProcessor;
use App\State\RegistrationProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Customer or administrator account.
 */
#[ORM\Entity]
#[ORM\Table(name: 'user_account')]
#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/register',
            input: RegistrationInput::class,
            processor: RegistrationProcessor::class,
        ),
        new Get(
            uriTemplate: '/me',
            uriVariables: [],
            security: "is_granted('ROLE_CUSTOMER')",
            provider: CurrentUserProvider::class,
        ),
        // Only the names can change: the email is the login, and the role is not writable.
        new Patch(
            uriTemplate: '/me',
            uriVariables: [],
            denormalizationContext: ['groups' => ['user:write']],
            security: "is_granted('ROLE_CUSTOMER')",
            // Without an identifier in the URL, API Platform would not load the account first.
            read: true,
            provider: CurrentUserProvider::class,
        ),
        new Post(
            uriTemplate: '/me/password',
            status: 204,
            security: "is_granted('ROLE_CUSTOMER')",
            input: PasswordChangeInput::class,
            output: false,
            processor: PasswordChangeProcessor::class,
        ),
        // A POST, because the confirmation needs a body and DELETE requests should not have one.
        new Post(
            uriTemplate: '/me/deletion',
            status: 204,
            security: "is_granted('ROLE_CUSTOMER')",
            input: AccountDeletionInput::class,
            output: false,
            processor: AccountDeletionProcessor::class,
        ),
    ],
    normalizationContext: ['groups' => ['user:read']],
)]
// Back office: the customers, without their addresses nor anything about their password.
#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: '/admin/users',
            parameters: [
                'search' => new QueryParameter(filter: new PartialSearchFilter(), property: 'email'),
            ],
        ),
        new Post(uriTemplate: '/admin/users/{id}/ban', status: 200, read: true, deserialize: false, throwOnNotFound: true, processor: BanProcessor::class),
        new Delete(uriTemplate: '/admin/users/{id}/ban', status: 200, processor: BanProcessor::class),
    ],
    normalizationContext: ['groups' => ['user:read', 'user:admin']],
    order: ['id' => 'DESC'],
    security: "is_granted('ROLE_ADMIN')",
)]
#[UniqueEntity('email', message: 'Cette adresse mail est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Hashed password: the plain value is never stored. */
    #[ORM\Column(length: 255)]
    private string $password = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $bannedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    /** @var Collection<int, Address> */
    #[ORM\OneToMany(targetEntity: Address::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $addresses;

    /** @param non-empty-string $email */
    public function __construct(
        #[ORM\Column(length: 180, unique: true)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        private string $email,
        #[ORM\Column(length: 50)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 50)]
        private string $firstName,
        #[ORM\Column(length: 50)]
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 50)]
        private string $lastName,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
        private Role $role,
    ) {
        $this->createdAt = new \DateTimeImmutable();
        $this->addresses = new ArrayCollection();
    }

    #[Groups(['user:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['user:read', 'order:admin'])]
    public function getEmail(): string
    {
        return $this->email;
    }

    /** @param non-empty-string $email */
    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    /** @return non-empty-string */
    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    #[Groups(['user:read', 'order:admin'])]
    public function getFirstName(): string
    {
        return $this->firstName;
    }

    #[Groups(['user:write'])]
    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    #[Groups(['user:read', 'order:admin'])]
    public function getLastName(): string
    {
        return $this->lastName;
    }

    #[Groups(['user:write'])]
    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getRole(): Role
    {
        return $this->role;
    }

    public function setRole(Role $role): void
    {
        $this->role = $role;
    }

    /** @return list<string> */
    #[Groups(['user:read'])]
    public function getRoles(): array
    {
        return [$this->role->getCode()];
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    /**
     * Required by Symfony 7.4, but nothing to erase: the plain password never reaches the entity.
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    #[Groups(['user:admin'])]
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[Groups(['user:admin'])]
    public function isBanned(): bool
    {
        return null !== $this->bannedAt;
    }

    public function ban(): void
    {
        $this->bannedAt ??= new \DateTimeImmutable();
    }

    public function unban(): void
    {
        $this->bannedAt = null;
    }

    #[Groups(['user:admin'])]
    public function isDeleted(): bool
    {
        return null !== $this->deletedAt;
    }

    /** @return Collection<int, Address> */
    public function getAddresses(): Collection
    {
        return $this->addresses;
    }

    /**
     * Erases personal data while keeping the row, so past orders stay valid for accounting.
     */
    public function anonymize(): void
    {
        $this->email = sprintf('deleted-%s@example.invalid', bin2hex(random_bytes(8)));
        $this->firstName = 'Compte';
        $this->lastName = 'supprimé';
        $this->password = '';
        $this->addresses->clear();
        $this->deletedAt = new \DateTimeImmutable();
    }
}
