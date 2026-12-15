<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Address;
use App\Entity\CareTip;
use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Plant;
use App\Entity\PlantPhoto;
use App\Entity\PlantStatus;
use App\Entity\Role;
use App\Entity\Species;
use App\Entity\User;
use App\Entity\Variety;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Sample data for development and tests only. This class is never loaded in production.
 */
final class AppFixtures extends Fixture
{
    public const string ADMIN_EMAIL = 'admin@edena.test';
    public const string CUSTOMER_EMAIL = 'julien@edena.test';
    public const string OTHER_CUSTOMER_EMAIL = 'camille@edena.test';
    public const string BANNED_EMAIL = 'banned@edena.test';

    /** Shared by every sample account. */
    public const string PASSWORD = 'Edena-Plants-2026!';

    private const string SUMMARY = 'Plante issue de culture in vitro, 100 % saine et sans parasite. ';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        (new Filesystem())->mirror($this->projectDir.'/fixtures/images', $this->projectDir.'/public/uploads/plants');

        $plants = $this->loadPlants($manager);
        $this->loadCareTips($manager);
        $this->loadCustomers($manager, $plants);
        $manager->flush();
    }

    /** @return array<string, Plant> */
    private function loadPlants(ObjectManager $manager): array
    {
        $monstera = new Species('Monstera');
        $alocasia = new Species('Alocasia');
        $manager->persist($monstera);
        $manager->persist($alocasia);

        $varieties = [
            'starlight' => new Variety('Monstera Starlight', $monstera, "La Monstera Starlight se distingue par ses feuilles vert profond traversées de marbrures blanc crème. Chaque feuille porte un motif différent, ce qui rend chaque plante unique.\n\nEn grandissant, elle développe des découpes et des perforations. Elle apprécie une lumière vive sans soleil direct et un substrat aéré."),
            'white-monster' => new Variety('Monstera White Monster', $monstera, "La Monstera White Monster offre une panachure blanche très contrastée sur un feuillage large.\n\nLes zones blanches ne produisent pas de chlorophylle : une bonne lumière est importante pour garder une croissance régulière."),
            'bulbasaur' => new Variety('Monstera Bulbasaur', $monstera, "La Monstera Bulbasaur est une variété de collection au feuillage vert intense, parcouru de reflets plus clairs.\n\nCompacte et vigoureuse, elle convient aussi aux collectionneurs qui débutent."),
            'black-velvet' => new Variety('Alocasia Black Velvet', $alocasia, "L’Alocasia Black Velvet garde une petite taille. Ses feuilles presque noires, au toucher velouté, sont parcourues de nervures argentées.\n\nElle demande une humidité élevée et un arrosage modéré."),
        ];
        array_map($manager->persist(...), $varieties);

        $plants = [
            'starlight' => $this->plant($manager, $varieties['starlight'], PlantStatus::AVAILABLE, '39.99', 15, 8, 'Feuillage panaché blanc crème sur fond vert profond.'),
            'starlight-large' => $this->plant($manager, $varieties['starlight'], PlantStatus::AVAILABLE, '64.99', 25, 1, 'Grand format à la panachure marquée.'),
            'white-monster' => $this->plant($manager, $varieties['white-monster'], PlantStatus::AVAILABLE, '59.99', 15, 3, 'Panachure blanche spectaculaire, feuillage large et contrasté.'),
            'bulbasaur' => $this->plant($manager, $varieties['bulbasaur'], PlantStatus::PRE_ORDER, '49.99', 15, 10, 'Feuillage vert intense, variété de collection.'),
            'black-velvet' => $this->plant($manager, $varieties['black-velvet'], PlantStatus::ACCLIMATING, '29.99', 10, 0, 'Feuilles veloutées presque noires.'),
        ];

        $this->photo($plants['starlight'], 'monstera-starlight', 'Monstera Starlight aux trois feuilles marbrées de crème, vue de dessus', 0);
        $this->photo($plants['starlight'], 'monstera-starlight-large', 'Monstera Starlight avec une feuille à moitié crème', 1);
        $this->photo($plants['starlight-large'], 'monstera-starlight-large', 'Grande Monstera Starlight avec une feuille à moitié crème', 0);
        $this->photo($plants['white-monster'], 'monstera-white-monster', 'Monstera White Monster aux feuilles finement mouchetées de blanc', 0);
        $this->photo($plants['bulbasaur'], 'monstera-bulbasaur', 'Monstera Bulbasaur aux feuilles vert foncé avec une jeune pousse dressée', 0);

        return $plants;
    }

    /** @param numeric-string $price */
    private function plant(ObjectManager $manager, Variety $variety, string $status, string $price, int $sizeCm, int $stock, string $summary): Plant
    {
        $plant = new Plant($variety, $this->reference($manager, PlantStatus::class, $status), $price, $sizeCm, $stock, self::SUMMARY.$summary);
        $manager->persist($plant);

        return $plant;
    }

    private function photo(Plant $plant, string $file, string $altText, int $position): void
    {
        new PlantPhoto($plant, '/uploads/plants/'.$file.'.webp', $altText, $position);
    }

    private function loadCareTips(ObjectManager $manager): void
    {
        $tips = [
            ['Déballez immédiatement', 'Ouvrez le colis dès réception. Les plantes ne supportent pas l’obscurité prolongée. Retirez délicatement tous les matériaux d’emballage.', 'package'],
            ['Vérifiez l’arrosage', 'Contrôlez le substrat au toucher. S’il est très sec, arrosez légèrement. Évitez un arrosage excessif, qui favorise la pourriture des racines.', 'droplet'],
            ['Humidité', 'Pour recréer une ambiance tropicale, placez votre plante dans une serre ou sous une bouteille percée.', 'waves'],
            ['Lumière', 'Placez votre plante à un endroit lumineux, sans soleil direct, ou sous une lampe horticole.', 'sun'],
            ['Adaptation', 'Ne rempotez pas immédiatement, pour éviter tout stress. Laissez la plante s’adapter à son nouvel environnement pendant plusieurs semaines.', 'leaf'],
            ['Température stable', 'Évitez les courants d’air et les écarts thermiques. La plupart de nos plantes tropicales apprécient 20 à 25 °C en toutes saisons.', 'thermometer'],
        ];

        foreach ($tips as $index => [$title, $content, $icon]) {
            $manager->persist(new CareTip($title, $content, $icon, $index + 1));
        }
    }

    /** @param array<string, Plant> $plants */
    private function loadCustomers(ObjectManager $manager, array $plants): void
    {
        $this->user($manager, self::ADMIN_EMAIL, 'Admin', 'Edena', Role::ADMIN);
        $this->user($manager, self::BANNED_EMAIL, 'Compte', 'Banni', Role::CUSTOMER)->ban();

        $julien = $this->user($manager, self::CUSTOMER_EMAIL, 'Julien', 'Martin', Role::CUSTOMER);
        $camille = $this->user($manager, self::OTHER_CUSTOMER_EMAIL, 'Camille', 'Durand', Role::CUSTOMER);
        $julienAddress = $this->address($julien, '12 rue des Lilas', '35000', 'Rennes');
        $camilleAddress = $this->address($camille, '4 place du Marché', '69002', 'Lyon');

        $delivered = new Order($julien, $this->reference($manager, OrderStatus::class, OrderStatus::DELIVERED), $julienAddress, '5.15');
        $delivered->addItem($plants['starlight'], 1);
        $confirmed = new Order($camille, $this->reference($manager, OrderStatus::class, OrderStatus::CONFIRMED), $camilleAddress);
        $confirmed->addItem($plants['starlight'], 2);
        $confirmed->addItem($plants['white-monster'], 1);
        $manager->persist($delivered);
        $manager->persist($confirmed);

        $conversation = new Conversation('Question sur l’arrosage', 'Julien Martin', self::CUSTOMER_EMAIL, $julien);
        new Message($conversation, 'Bonjour, à quelle fréquence faut-il arroser la Monstera Starlight en hiver ?');
        new Message($conversation, 'Bonjour Julien, attendez que le substrat soit sec sur deux centimètres, soit environ tous les dix jours.', true);
        $manager->persist($conversation);
    }

    /** @param non-empty-string $email */
    private function user(ObjectManager $manager, string $email, string $firstName, string $lastName, string $role): User
    {
        $user = new User($email, $firstName, $lastName, $this->reference($manager, Role::class, $role));
        $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));
        $manager->persist($user);

        return $user;
    }

    private function address(User $user, string $street, string $postalCode, string $city): Address
    {
        $address = new Address($user, $street, $postalCode, $city);
        $user->getAddresses()->add($address);

        return $address;
    }

    /**
     * Finds a row created by the migrations.
     *
     * @template T of Role|PlantStatus|OrderStatus
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function reference(ObjectManager $manager, string $class, string $code): Role|PlantStatus|OrderStatus
    {
        return $manager->getRepository($class)->findOneBy(['code' => $code])
            ?? throw new \LogicException(sprintf('Run the migrations first: "%s" is missing.', $code));
    }
}
