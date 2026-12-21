<?php

namespace App\Tests\MessageHandler\Subscriber;

use App\Entity\SubscriberExport;
use App\Entity\Type\MediaFolder;
use App\Entity\Type\SubscriberExportStatus;
use App\Service\Media\MediaService;
use App\Service\Subscriber\Message\DeleteOldSubscriberExportsMessage;
use App\Service\Subscriber\MessageHandler\DeleteOldSubscriberExportsMessageHandler;
use App\Tests\Case\KernelTestCase;
use App\Tests\Factory\MediaFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SubscriberExportFactory;
use League\Flysystem\Filesystem;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DeleteOldSubscriberExportsMessageHandler::class)]
class DeleteOldSubscriberExportsMessageHandlerTest extends KernelTestCase
{
    public function test_deletes_old_exports(): void
    {
        $newsletter = NewsletterFactory::createOne();

        $mediaService = $this->container->get(MediaService::class);
        assert($mediaService instanceof MediaService);
        $filesystem = $this->container->get(Filesystem::class);
        assert($filesystem instanceof Filesystem);

        $createMedia = function (MediaFolder $folder, string $createdAt) use ($newsletter, $mediaService, $filesystem) {
            $media = MediaFactory::createOne([
                'newsletter' => $newsletter,
                'folder' => $folder,
                'created_at' => new \DateTimeImmutable($createdAt),
                'extension' => 'csv',
            ]);
            $filesystem->write($mediaService->getUploadPath($media), 'content');
            return $media;
        };

        $oldMedia = $createMedia(MediaFolder::EXPORT, '-8 days');
        $recentMedia = $createMedia(MediaFolder::EXPORT, '-2 days');
        $oldOtherFolderMedia = $createMedia(MediaFolder::NEWSLETTER_IMAGES, '-10 days');

        $oldExport = SubscriberExportFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberExportStatus::COMPLETED,
            'media' => $oldMedia,
            'created_at' => new \DateTimeImmutable('-8 days'),
        ]);
        $recentExport = SubscriberExportFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberExportStatus::COMPLETED,
            'media' => $recentMedia,
            'created_at' => new \DateTimeImmutable('-2 days'),
        ]);
        $oldFailedExport = SubscriberExportFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberExportStatus::FAILED,
            'created_at' => new \DateTimeImmutable('-8 days'),
        ]);
        $recentFailedExport = SubscriberExportFactory::createOne([
            'newsletter' => $newsletter,
            'status' => SubscriberExportStatus::FAILED,
            'created_at' => new \DateTimeImmutable('-2 days'),
        ]);

        $oldExportId = $oldExport->getId();
        $recentExportId = $recentExport->getId();
        $oldFailedExportId = $oldFailedExport->getId();
        $recentFailedExportId = $recentFailedExport->getId();

        $transport = $this->transport('scheduler_default');
        $transport->send(new DeleteOldSubscriberExportsMessage());
        $this->em->clear();
        $transport->throwExceptions()->process();
        $this->em->clear();

        $this->assertNull($mediaService->getMediaByUuid($oldMedia->getUuid()));
        $this->assertNotNull($mediaService->getMediaByUuid($recentMedia->getUuid()));
        $this->assertNotNull($mediaService->getMediaByUuid($oldOtherFolderMedia->getUuid()));

        $this->assertFalse($filesystem->fileExists($mediaService->getUploadPath($oldMedia)));
        $this->assertTrue($filesystem->fileExists($mediaService->getUploadPath($recentMedia)));
        $this->assertTrue($filesystem->fileExists($mediaService->getUploadPath($oldOtherFolderMedia)));

        $repo = $this->em->getRepository(SubscriberExport::class);
        $this->assertNull($repo->find($oldExportId));
        $this->assertNotNull($repo->find($recentExportId));
        $this->assertNull($repo->find($oldFailedExportId));
        $this->assertNotNull($repo->find($recentFailedExportId));
    }
}
