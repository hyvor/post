<?php

namespace App\Api\Public\Controller\Subscriber;

use App\Api\Public\Input\Subscriber\PreferencesInput;
use App\Api\Public\Object\Form\FormListObject;
use App\Entity\NewsletterList;
use App\Entity\Send;
use App\Entity\Type\ListRemovalReason;
use App\Entity\Type\SubscriberStatus;
use App\Service\Issue\Dto\UpdateSendDto;
use App\Service\Issue\SendService;
use App\Service\NewsletterList\NewsletterListService;
use App\Service\Subscriber\Dto\UpdateSubscriberDto;
use App\Service\Subscriber\SubscriberService;
use Hyvor\Internal\Util\Crypt\Encryption;
use Illuminate\Contracts\Encryption\DecryptException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

class SubscriberController extends AbstractController
{
    use ClockAwareTrait;

    public function __construct(
        private SubscriberService $subscriberService,
        private SendService $sendService,
        private NewsletterListService $newsletterListService,
        private Encryption $encryption,
    ) {}

    #[Route('/subscriber/confirm', methods: ['GET'])]
    public function confirm(Request $request): JsonResponse
    {
        $token = $request->query->getString('token');

        try {
            $data = $this->encryption->decrypt($token);
        } catch (DecryptException) {
            throw new BadRequestHttpException('Invalid confirmation token.');
        }

        if (!$data || !is_array($data) || !isset($data['subscriber_id'], $data['expires_at']) || !is_int($data['subscriber_id'])) {
            throw new BadRequestHttpException('Invalid confirmation token.');
        }

        $subscriber = $this->subscriberService->getSubscriberById($data['subscriber_id']);
        if (!$subscriber) {
            throw new BadRequestHttpException('Subscriber not found.');
        }

        assert(is_string($data['expires_at']));
        if (new \DateTimeImmutable($data['expires_at'])->getTimestamp() < $this->now()->getTimestamp()) {
            throw new BadRequestHttpException(
                'The confirmation link has expired. Please request a new confirmation link.',
            );
        }

        // lists requested through the public form by an existing subscriber
        $listIds = $data['list_ids'] ?? [];
        if (!is_array($listIds) || !array_is_list($listIds) || array_any($listIds, fn($id) => !is_int($id))) {
            throw new BadRequestHttpException('Invalid confirmation token.');
        }
        /** @var int[] $listIds */

        $updates = new UpdateSubscriberDto();
        $updates->optInAt = $this->now();

        if ($subscriber->getStatus() !== SubscriberStatus::SUBSCRIBED) {
            $updates->status = SubscriberStatus::SUBSCRIBED;
            $updates->subscribedAt = $this->now();
        }

        if (count($listIds) > 0) {
            $subscriberLists = $subscriber->getLists()->toArray();
            $newsletterLists = $this->newsletterListService->getListsOfNewsletter($subscriber->getNewsletter());

            foreach ($newsletterLists as $list) {
                if (!in_array($list->getId(), $listIds, true)) {
                    continue;
                }
                if (!array_find($subscriberLists, fn($l) => $l->getId() === $list->getId())) {
                    $subscriberLists[] = $list;
                }
            }

            $updates->lists = $subscriberLists;
        }

        $this->subscriberService->updateSubscriber($subscriber, $updates);

        return new JsonResponse();
    }

    /**
     * RFC 8058 one-click unsubscribe endpoint
     */
    #[Route('/subscriber/unsubscribe', methods: ['POST'])]
    public function oneClickUnsubscribe(Request $request): JsonResponse
    {
        $send = $this->getSendFromToken($request->query->getString('token'));
        $this->updateSubscriberLists($send, []);

        return new JsonResponse();
    }

    #[Route('/subscriber/preferences', methods: ['POST'])]
    public function unsubscribe(
        #[MapRequestPayload] PreferencesInput $input,
    ): JsonResponse {
        $send = $this->getSendFromToken($input->token);
        $lists = [];

        if (count($input->list_ids)) {
            $missingListIds = $this->newsletterListService->getMissingListIdsOfNewsletter(
                $send->getNewsletter(),
                $input->list_ids,
            );

            if ($missingListIds !== null) {
                throw new UnprocessableEntityHttpException("List with id {$missingListIds[0]} not found");
            }

            $lists = $this->newsletterListService->getListsByIds($send->getNewsletter(), $input->list_ids);
        }

        $this->updateSubscriberLists($send, $lists);

        $lists = $this->newsletterListService->getListsOfNewsletter($send->getNewsletter());

        return new JsonResponse([
            'email' => $send->getSubscriber()->getEmail(),
            'lists' => array_map(fn($list) => new FormListObject($list), $lists),
        ]);
    }

    private function getSendFromToken(string $token): Send
    {
        try {
            $sendId = $this->encryption->decrypt($token);
        } catch (DecryptException) {
            throw new BadRequestHttpException('Invalid unsubscribe token.');
        }

        if (!$sendId || !is_int($sendId)) {
            throw new BadRequestHttpException('Invalid unsubscribe token.');
        }

        $send = $this->sendService->getSendById($sendId);

        if (!$send) {
            throw new BadRequestHttpException('Newsletter send not found.');
        }

        return $send;
    }

    /**
     * Sets the subscriber's lists and records the unsubscribe on the send.
     * An empty $lists unsubscribes the subscriber from all lists.
     * @param NewsletterList[] $lists
     */
    private function updateSubscriberLists(Send $send, array $lists): void
    {
        $updates = new UpdateSubscriberDto();
        $updates->lists = $lists;
        $this->subscriberService->updateSubscriber(
            $send->getSubscriber(),
            $updates,
            listRemovalReason: ListRemovalReason::UNSUBSCRIBE
        );

        $isUnsubscribed = count($lists) === 0;
        $wasUnsubscribed = $send->getUnsubscribeAt() !== null;

        if ($isUnsubscribed !== $wasUnsubscribed) {
            $sendUpdates = new UpdateSendDto();
            $sendUpdates->unsubscribeAt = $isUnsubscribed ? $this->now() : null;
            $this->sendService->updateSend($send, $sendUpdates);
        }
    }
}
