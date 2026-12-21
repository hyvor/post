<?php

namespace App\Service\Subscriber\MessageHandler;

use App\Entity\Media;
use App\Entity\SubscriberExport;
use App\Entity\Type\MediaFolder;
use App\Service\Media\MediaDeleteException;
use App\Service\Media\MediaService;
use App\Service\Subscriber\Message\DeleteOldSubscriberExportsMessage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class DeleteOldSubscriberExportsMessageHandler
{
    use ClockAwareTrait;

    public const int RETENTION_DAYS = 7;

    public function __construct(
        private EntityManagerInterface $em,
        private MediaService $mediaService,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(DeleteOldSubscriberExportsMessage $message): void
    {
        $before = $this->now()->modify('-' . self::RETENTION_DAYS . ' days');

        /** @var array<Media> $media */
        $media = $this->em->createQueryBuilder()
            ->select('m')
            ->from(Media::class, 'm')
            ->where('m.folder = :folder')
            ->andWhere('m.created_at < :before')
            ->setParameter('folder', MediaFolder::EXPORT)
            ->setParameter('before', $before)
            ->getQuery()
            ->getResult();

        foreach ($media as $item) {
            try {
                // the subscriber_exports row is removed by ON DELETE CASCADE
                $this->mediaService->delete($item);
            } catch (MediaDeleteException) {
                $this->logger->error('Failed to delete export media', [
                    'media_id' => $item->getId(),
                ]);
            }
        }

        // exports without a file (failed or stuck)
        $this->em->createQueryBuilder()
            ->delete(SubscriberExport::class, 'se')
            ->where('se.media IS NULL')
            ->andWhere('se.created_at < :before')
            ->setParameter('before', $before)
            ->getQuery()
            ->execute();
    }
}
