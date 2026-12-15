<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\AppFixtures;
use App\Entity\Plant;
use App\Entity\PlantPhoto;
use App\Entity\PlantStatus;
use App\Entity\Variety;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AdminPlantTest extends ApiTestCase
{
    /** @var list<string> files created by the tests */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function testAnAdministratorManagesAPlant(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $plant = $this->api('POST', '/admin/plants', $this->form());
        self::assertResponseStatusCodeSame(201);
        self::assertSame('49.90', $plant['price']);
        $path = '/admin/plants/'.$plant['id'];

        $updated = $this->api('PUT', $path, ['stock' => 0, 'status' => PlantStatus::ARCHIVED] + $this->form());
        self::assertResponseIsSuccessful();
        self::assertSame(0, $updated['stock']);
        self::assertSame(PlantStatus::ARCHIVED, $updated['status']['code']);

        $this->api('DELETE', $path);
        self::assertResponseStatusCodeSame(204);
        $this->api('GET', $path);
        self::assertResponseStatusCodeSame(404);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidForms(): iterable
    {
        yield 'negative price' => [['price' => '-5'], 'price'];
        yield 'three decimals' => [['price' => '5.999'], 'price'];
        yield 'negative stock' => [['stock' => -1], 'stock'];
        yield 'unknown status' => [['status' => 'free'], 'status'];
        yield 'no size' => [['sizeCm' => 0], 'sizeCm'];
        yield 'no summary' => [['summary' => ' '], 'summary'];
        yield 'no variety' => [['varietyId' => 0], 'varietyId'];
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('invalidForms')]
    public function testInvalidFormsAreRefused(array $change, string $field): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);

        self::assertSame([$field], self::invalidFields($this->api('POST', '/admin/plants', $change + $this->form())));
    }

    public function testAnOrderedPlantCannotBeDeleted(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $plant = $this->entityManager()->getRepository(Plant::class)->findOneBy(['price' => '39.99']);

        $response = $this->api('DELETE', '/admin/plants/'.$plant?->getId());

        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('Archivez-la', $response['detail']);
        self::assertStringNotContainsString('SQLSTATE', $response['detail']);
    }

    public function testAVarietyIsCreatedWithItsSpecies(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $form = ['name' => 'Philodendron Pink Princess', 'species' => 'Philodendron', 'description' => 'Feuillage rose et vert.'];
        $variety = $this->api('POST', '/admin/varieties', $form);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Philodendron', $variety['species']['name']);

        self::assertSame(['name'], self::invalidFields($this->api('POST', '/admin/varieties', $form)));

        $this->api('DELETE', '/admin/varieties/'.$variety['id']);
        self::assertResponseStatusCodeSame(204);
    }

    public function testAVarietyInUseCannotBeDeleted(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $this->api('DELETE', '/admin/varieties/'.$this->form()['varietyId']);

        self::assertResponseStatusCodeSame(409);
    }

    public function testAPhotoIsConvertedAndLosesItsMetadata(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $plant = $this->api('POST', '/admin/plants', $this->form());

        // 2000 x 1000 pixels, taken with a rotated phone, with a comment hidden in the file.
        $updated = $this->upload($plant['id'], $this->jpeg(2000, 1000, rotated: true), 'Feuille panachée');

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Feuille panachée', $updated['photos'][0]['altText']);
        self::assertMatchesRegularExpression('#^/uploads/plants/[0-9a-f]{32}\.webp$#', $updated['photos'][0]['path']);
        $file = $this->publicFile($updated['photos'][0]['path']);
        self::assertSame('image/webp', mime_content_type($file));
        self::assertSame([600, 1200], array_slice((array) getimagesize($file), 0, 2));
        self::assertStringNotContainsString('SECRET-GPS', (string) file_get_contents($file));

        $this->api('DELETE', '/admin/photos/'.$updated['photos'][0]['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertFileDoesNotExist($file);
    }

    public function testAFileUsedByAnotherPlantIsKept(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $photos = $this->entityManager()->getRepository(PlantPhoto::class)->findBy(['path' => '/uploads/plants/monstera-starlight-large.webp']);
        self::assertGreaterThan(1, count($photos));

        $this->api('DELETE', '/admin/photos/'.$photos[0]->getId());

        self::assertResponseStatusCodeSame(204);
        self::assertFileExists(self::getContainer()->getParameter('kernel.project_dir').'/public'.$photos[0]->getPath());
    }

    /** @return iterable<string, array{string, string}> */
    public static function dangerousFiles(): iterable
    {
        yield 'script with an image name' => ['photo.jpg', '<?php system($_GET["c"]);'];
        yield 'image header followed by a script' => ['photo.gif', 'GIF89a<?php system($_GET["c"]);'];
        yield 'SVG with a script' => ['photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'];
    }

    #[DataProvider('dangerousFiles')]
    public function testDangerousFilesAreRefused(string $name, string $content): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $plant = $this->api('POST', '/admin/plants', $this->form());
        $file = $this->temporaryFile();
        file_put_contents($file, $content);

        $response = $this->upload($plant['id'], new UploadedFile($file, $name, 'image/jpeg', test: true), 'Photo');

        self::assertSame(['file'], self::invalidFields($response));
    }

    public function testAPhotoNeedsADescription(): void
    {
        $this->login(AppFixtures::ADMIN_EMAIL);
        $plant = $this->api('POST', '/admin/plants', $this->form());

        self::assertSame(['altText'], self::invalidFields($this->upload($plant['id'], $this->jpeg(400, 400), '')));
    }

    public function testOnlyAdministratorsEnterTheBackOffice(): void
    {
        $id = $this->entityManager()->getRepository(Plant::class)->findOneBy([])?->getId();
        $requests = [
            ['GET', '/admin/plants'], ['GET', "/admin/plants/$id"], ['POST', '/admin/plants'], ['PUT', "/admin/plants/$id"],
            ['DELETE', "/admin/plants/$id"], ['POST', "/admin/plants/$id/photos"], ['DELETE', '/admin/photos/1'],
            ['GET', '/admin/varieties'], ['POST', '/admin/varieties'],
        ];
        foreach ($requests as [$method, $path]) {
            $this->api($method, $path, $this->form());
            self::assertResponseStatusCodeSame(401, "visitor: $method $path");
        }

        $this->login(AppFixtures::CUSTOMER_EMAIL);
        foreach ($requests as [$method, $path]) {
            $this->api($method, $path, $this->form());
            self::assertResponseStatusCodeSame(403, "customer: $method $path");
        }
    }

    /** @return array<string, mixed> */
    private function form(): array
    {
        $variety = $this->entityManager()->getRepository(Variety::class)->findOneBy(['name' => 'Monstera Starlight']);

        return ['varietyId' => $variety?->getId(), 'status' => 'available', 'price' => '49.90', 'sizeCm' => 20, 'stock' => 4, 'summary' => 'Jeune plant vigoureux.'];
    }

    /** @return array<array-key, mixed> */
    private function upload(int $plantId, UploadedFile $file, string $altText): array
    {
        $this->client->request('POST', "/api/admin/plants/$plantId/photos", ['altText' => $altText], ['file' => $file], ['HTTP_ACCEPT' => 'application/json']);
        $response = json_decode((string) $this->client->getResponse()->getContent(), true);

        return is_array($response) ? $response : [];
    }

    /**
     * Builds a JPEG file.
     *
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    private function jpeg(int $width, int $height, bool $rotated = false): UploadedFile
    {
        $path = $this->temporaryFile();
        imagejpeg(imagecreatetruecolor($width, $height), $path);
        if ($rotated) {
            // Minimal EXIF block with Orientation = 6 (phone held upright), then a JPEG comment.
            $exif = "Exif\0\0II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
            $comment = 'SECRET-GPS 48.1173,-1.6778';
            $blocks = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif."\xFF\xFE".pack('n', strlen($comment) + 2).$comment;
            $jpeg = (string) file_get_contents($path);
            file_put_contents($path, substr($jpeg, 0, 2).$blocks.substr($jpeg, 2));
        }

        return new UploadedFile($path, 'IMG_0001.jpg', 'image/jpeg', test: true);
    }

    private function temporaryFile(): string
    {
        return $this->files[] = (string) tempnam(sys_get_temp_dir(), 'edena');
    }

    private function publicFile(string $path): string
    {
        return $this->files[] = self::getContainer()->getParameter('kernel.project_dir').'/public'.$path;
    }
}
