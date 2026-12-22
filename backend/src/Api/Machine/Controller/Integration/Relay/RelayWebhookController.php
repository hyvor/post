<?php

namespace App\Api\Machine\Controller\Integration\Relay;

use App\Entity\Type\RelayDomainStatus;
use App\Entity\Type\SendStatus;
use App\Service\Domain\DomainService;
use App\Service\Domain\Dto\UpdateDomainDto;
use App\Service\AppConfig;
use App\Service\Issue\Dto\UpdateSendDto;
use App\Service\Issue\SendService;
use App\Service\Subscriber\Message\UnsubscribeByEmailMessage;
use App\Service\Subscriber\SubscriberService;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @phpstan-type SendRecipientWebhookPayload array{
 *     'send': array{'headers': array<string, string>},
 *     'attempt'?: array{'created_at': int}
 * }
 *
 * @phpstan-type DomainStatusChangedPayload array{
 *     'domain': array{'domain': string},
 *     'new_status': string
 * }
 *
 * @phpstan-type SuppressionCreatedPayload array{
 *     'suppression': array{
 *          'email': string,
 *          'reason': string,
 *          'description'?: string
 *     }
 * }
 */
class RelayWebhookController extends AbstractController
{
    use ClockAwareTrait;

    public function __construct(
        private AppConfig         $appConfig,
        private DomainService     $domainService,
        private SendService       $sendService,
        private MessageBusInterface $messageBus,
    ) {}

    #[Route('/integration/relay/webhook', methods: 'POST')]
    public function handleWebhook(Request $request): JsonResponse
    {
        $content = $request->getContent();

        $secret = $this->appConfig->getRelayWebhookSecret();
        if ($secret === '') {
            throw new UnauthorizedHttpException('', 'Webhook secret is not configured');
        }

        $signature = $request->headers->get('X-Signature');
        if ($signature === null) {
            throw new UnauthorizedHttpException('', 'Missing webhook signature');
        }

        $expected = hash_hmac('sha256', $content, $secret);
        if (!hash_equals($expected, $signature)) {
            throw new UnauthorizedHttpException('', 'Invalid webhook signature');
        }

        /** @var array{
         *     'event': string,
         *     'payload': array<string, mixed>
         *  } $data
         */
        $data = json_decode($content, true);

        $event = $data['event'];
        $payload = $data['payload'];

        /** **************** EVENTS **************** */
        if (str_starts_with($event, 'send.recipient.')) {
            /** @var SendRecipientWebhookPayload $payload */
            $this->handleSendRecipientWebhooks($payload, $event);
        }

        if ($event === 'domain.status.changed') {
            /** @var DomainStatusChangedPayload $payload */
            $this->handleDomainStatusChanged($payload);
        }

        if ($event === 'suppression.created') {
            /** @var SuppressionCreatedPayload $payload */
            $this->handleSuppressionCreated($payload);
        }

        return new JsonResponse();
    }

    /** @param SendRecipientWebhookPayload $payload */
    private function handleSendRecipientWebhooks(array $payload, string $event): void
    {
        $send = $payload['send'];

        if (empty($send['headers']['X-Newsletter-Send-ID'])) {
            return;
        }

        $sendId = $send['headers']['X-Newsletter-Send-ID'];
        $send = $this->sendService->getSendById((int)$sendId);

        if ($send === null) {
            throw new BadRequestHttpException('Send not found');
        }

        $updates = new UpdateSendDto();

        $eventTime = isset($payload['attempt'])
            ? \DateTimeImmutable::createFromTimestamp($payload['attempt']['created_at'])
            : $this->now();

        if ($event === 'send.recipient.accepted') {
            $updates->deliveredAt = $eventTime;
            $updates->status = SendStatus::SENT;
        }
        if (
            $event === 'send.recipient.failed'
            || $event === 'send.recipient.suppressed'
        ) {
            $updates->failedAt = $eventTime;
            $updates->status = SendStatus::FAILED;
        }
        if ($event === 'send.recipient.bounced') {
            $updates->bouncedAt = $eventTime;
            $updates->status = SendStatus::FAILED;
        }
        if ($event === 'send.recipient.complained') {
            $updates->complainedAt = $eventTime;
        }

        $this->sendService->updateSend($send, $updates);
    }

    /** @param DomainStatusChangedPayload $payload */
    private function handleDomainStatusChanged(array $payload): void
    {
        $domainName = $payload['domain']['domain'];
        $domain = $this->domainService->getDomainByDomainName($domainName);

        if ($domain === null) {
            throw new BadRequestHttpException('Domain not found');
        }

        $newStatus = RelayDomainStatus::from($payload['new_status']);

        $updates = new UpdateDomainDto();
        $updates->relayStatus = $newStatus;

        $this->domainService->updateDomain($domain, $updates);
    }

    /** @param SuppressionCreatedPayload $payload */
    private function handleSuppressionCreated(array $payload): void
    {
        $suppression = $payload['suppression'];
        $suppressedEmail = $suppression['email'];
        $reason = $suppression['reason'];
        $description = $suppression['description'] ?? null;

        $reasonText = "$reason" . ($description ? " - $description" : '');

        $this->messageBus->dispatch(
            new UnsubscribeByEmailMessage(
                $suppressedEmail,
                mb_substr($reasonText, 0, 255)
            )
        );
    }
}
