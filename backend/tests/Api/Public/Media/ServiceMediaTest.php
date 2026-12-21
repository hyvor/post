<?php

namespace App\Tests\Api\Public\Media;

use App\Api\Public\Controller\Media\MediaController;
use App\Entity\Media;
use App\Entity\Type\MediaFolder;
use App\Service\Media\MediaService;
use App\Tests\Case\WebTestCase;
use App\Tests\Factory\MediaFactory;
use App\Tests\Factory\NewsletterFactory;
use League\Flysystem\Filesystem;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Uid\Uuid;

#[CoversClass(MediaController::class)]
#[CoversClass(MediaService::class)]
class ServiceMediaTest extends WebTestCase
{

    use ClockSensitiveTrait;

    public function test_fails_when_media_not_found(): void
    {
        $uuid = Uuid::v4();
        $this->publicApi(
            'GET',
            '/media/' . $uuid . '.txt',
        );

        $this->assertResponseStatusCodeSame(404);
        $json = $this->getJson();
        $this->assertSame('Media not found', $json['message']);
    }

    public function test_fails_when_media_extension_does_not_match(): void
    {
        $media = MediaFactory::createOne([
            'extension' => 'jpg',
        ]);

        $this->publicApi(
            'GET',
            '/media/' . $media->getUuid() . '.txt',
        );

        $this->assertResponseStatusCodeSame(404);
        $json = $this->getJson();
        $this->assertSame('Media not found.', $json['message']);
    }

    public function test_when_private(): void
    {
        $newsletter = NewsletterFactory::createOne();
        $media = MediaFactory::createOne([
            'is_private' => true,
            'extension' => 'txt',
        ]);

        $this->publicApi(
            'GET',
            '/media/' . $media->getUuid() . '.txt',
        );

        $this->assertResponseStatusCodeSame(403);
        $json = $this->getJson();
        $this->assertSame('Not authorized to access this media', $json['message']);
    }

    private function createPrivateMedia(string $content = 'email,status'): Media
    {
        $filesystem = $this->container->get(Filesystem::class);
        assert($filesystem instanceof Filesystem);
        $mediaService = $this->container->get(MediaService::class);
        assert($mediaService instanceof MediaService);

        $media = MediaFactory::createOne([
            'folder' => MediaFolder::EXPORT,
            'is_private' => true,
            'extension' => 'csv',
            'original_name' => 'subscribers.csv',
            'size' => strlen($content),
        ]);

        $filesystem->write($mediaService->getUploadPath($media), $content);

        return $media;
    }

    /**
     * @return array{string, string} path and query string of the signed URL
     */
    private function signedPath(Media $media): array
    {
        $mediaService = $this->container->get(MediaService::class);
        assert($mediaService instanceof MediaService);

        $url = $mediaService->getSignedUrl($media);
        $parts = parse_url($url);
        assert(is_array($parts) && isset($parts['path'], $parts['query']));

        $path = substr($parts['path'], strlen('/api/public'));
        return [$path, $parts['query']];
    }

    public function test_serves_private_media_with_valid_signature(): void
    {
        static::mockTime(new \DateTimeImmutable('2026-01-01 00:00:00'));
        $media = $this->createPrivateMedia('email,status');
        [$path, $query] = $this->signedPath($media);

        $this->assertStringContainsString('expires=' . (strtotime('2026-01-01 00:00:00') + MediaService::SIGNED_URL_TTL), $query);

        $this->publicApi('GET', $path . '?' . $query);

        $this->assertResponseStatusCodeSame(200);
        $this->assertResponseHeaderSame('Cache-Control', 'no-store, private');
        $this->assertResponseHeaderSame('Content-Disposition', 'attachment; filename=subscribers.csv');
        $this->assertResponseHeaderSame('X-Robots-Tag', 'noindex');
        $this->assertSame('email,status', $this->client->getInternalResponse()->getContent());
    }

    public function test_private_media_fails_with_expired_signature(): void
    {
        static::mockTime(new \DateTimeImmutable('2026-01-01 00:00:00'));
        $media = $this->createPrivateMedia();
        [$path, $query] = $this->signedPath($media);

        static::mockTime(new \DateTimeImmutable('2026-01-01 00:00:00')->modify('+' . (MediaService::SIGNED_URL_TTL + 1) . ' seconds'));

        $this->publicApi('GET', $path . '?' . $query);
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('Not authorized to access this media', $this->getJson()['message']);
    }

    public function test_private_media_fails_with_invalid_signature(): void
    {
        $media = $this->createPrivateMedia();
        [$path, $query] = $this->signedPath($media);
        parse_str($query, $params);
        assert(is_string($params['expires']));

        // tampered signature
        $this->publicApi('GET', $path . '?expires=' . $params['expires'] . '&signature=' . str_repeat('a', 64));
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('Not authorized to access this media', $this->getJson()['message']);

        // extended expiry
        $this->publicApi('GET', $path . '?' . str_replace('expires=' . $params['expires'], 'expires=' . ((int)$params['expires'] + 1000), $query));
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('Not authorized to access this media', $this->getJson()['message']);

        // signature of another media
        $other = $this->createPrivateMedia();
        [, $otherQuery] = $this->signedPath($other);
        $this->publicApi('GET', $path . '?' . $otherQuery);
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('Not authorized to access this media', $this->getJson()['message']);

        // array params
        $this->publicApi('GET', $path . '?expires[]=1&signature[]=1');
        $this->assertResponseStatusCodeSame(400);
    }

    public function test_serves_media(): void
    {
        $uuid = Uuid::v4();
        $newsletter = NewsletterFactory::createOne();

        $filesystem = $this->container->get(Filesystem::class);
        assert($filesystem instanceof Filesystem);

        $mediaService = $this->container->get(MediaService::class);
        assert($mediaService instanceof MediaService);

        $content = 'Hello World';
        $media = MediaFactory::createOne([
            'newsletter' => $newsletter,
            'uuid' => $uuid,
            'extension' => 'txt',
            'size' => strlen($content),
        ]);

        $filesystem->write(
            $mediaService->getUploadPath($media),
            $content,
        );

        $response = $this->publicApi(
            'GET',
            '/media/' . $uuid . '.txt',
        );
        $this->assertInstanceOf(StreamedResponse::class, $response);

        $this->assertResponseStatusCodeSame(200);
        $this->assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        $this->assertResponseHeaderSame('Content-Length', (string)$media->getSize());
        $this->assertResponseHeaderSame('Cache-Control', 'max-age=31536000, public');
        $this->assertSame($content, $this->client->getInternalResponse()->getContent());
    }

}