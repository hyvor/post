<?php

declare(strict_types=1);

namespace App\Api\Public\Controller\Form;

use App\Api\Public\Input\Form\FormInitInput;
use App\Api\Public\Input\Form\FormSubscribeInput;
use App\Api\Public\Object\Form\FormListObject;
use App\Api\Public\Object\Form\FormSubscriberObject;
use App\Api\Public\Object\Form\Newsletter\FormNewsletterObject;
use App\Entity\Newsletter;
use App\Entity\Type\ListRemovalReason;
use App\Entity\Type\SubscriberSource;
use App\Entity\Type\SubscriberStatus;
use App\Service\AppConfig;
use App\Service\Ip\IpService;
use App\Service\NewsletterList\Exception\ListsNotFoundException;
use App\Service\NewsletterList\NewsletterListService;
use App\Service\Newsletter\NewsletterService;
use App\Service\Subscriber\Dto\UpdateSubscriberDto;
use App\Service\Subscriber\SubscriberService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{

    use ClockAwareTrait;

    public function __construct(
        private NewsletterService $newsletterService,
        private NewsletterListService $newsletterListService,
        private SubscriberService $subscriberService,
        private AppConfig $appConfig,
        private IpService $ipService,
    ) {}

    #[Route('/form/init', methods: 'POST')]
    public function init(#[MapRequestPayload] FormInitInput $input): JsonResponse
    {
        $newsletter = $this->resolveNewsletter($input->newsletter_id, $input->newsletter_subdomain);

        if (!$newsletter) {
            throw new UnprocessableEntityHttpException('Newsletter not found');
        }

        $listIds = $input->list_ids;

        if ($listIds !== null) {
            $missingListIds = $this->newsletterListService->getMissingListIdsOfNewsletter(
                $newsletter,
                $listIds,
            );
            if ($missingListIds !== null) {
                throw new UnprocessableEntityHttpException("List with id {$missingListIds[0]} not found");
            }

            $lists = $this->newsletterListService->getListsByIds($newsletter, $listIds);
        } else {
            $lists = $this->newsletterListService->getListsOfNewsletter($newsletter);
        }

        return new JsonResponse([
            'newsletter' => new FormNewsletterObject($newsletter),
            'is_subscribed' => false,
            'lists' => array_map(fn($list) => new FormListObject($list), $lists),
        ]);
    }

    #[Route('/form/subscribe', methods: 'POST')]
    public function subscribe(
        #[MapRequestPayload] FormSubscribeInput $input,
        Request $request,
    ): JsonResponse {
        $ip = $this->ipService->resolveIp($request);
        $newsletter = $this->resolveNewsletter($input->newsletter_id, $input->newsletter_subdomain);

        if (!$newsletter) {
            throw new UnprocessableEntityHttpException('Newsletter not found');
        }

        $listsInput = $input->lists ?? $input->list_ids;

        try {
            $lists = $listsInput === null
                ? $this->newsletterListService->getListsOfNewsletter($newsletter)
                : $this->newsletterListService->resolveLists($newsletter, $listsInput);
        } catch (ListsNotFoundException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage());
        }

        if (count($lists) === 0) {
            throw new UnprocessableEntityHttpException('You must select at least one list.');
        }

        $email = $input->email;
        $subscriber = $this->subscriberService->getSubscriberByEmail($newsletter, $email);

        if ($subscriber) {
            $update = new UpdateSubscriberDto();

            // merge lists
            $subscriberLists = $subscriber->getLists()->toArray();
            foreach ($lists as $listToAdd) {
                if (!array_find($subscriberLists, fn($l) => $l->getId() === $listToAdd->getId())) {
                    $subscriberLists[] = $listToAdd;
                }
            }
            $update->lists = $subscriberLists;

            $this->subscriberService->updateSubscriber(
                $subscriber,
                $update,
                // generally, this should not be used since we do not remove lists
                // but sending just in case to prevent removals being marked as unsubscribes
                ListRemovalReason::OTHER,
            );
        } else {
            $subscriber = $this->subscriberService->createSubscriber(
                $newsletter,
                $email,
                $lists,
                SubscriberStatus::PENDING,
                SubscriberSource::FORM,
                $ip,
                sendConfirmationEmail: true,
            );
        }

        return new JsonResponse(new FormSubscriberObject($subscriber));
    }

    #[Route('/form/render', methods: 'GET')]
    public function renderForm(Request $request): Response
    {
        $id = $request->query->getInt('id');

        $newsletter = $this->newsletterService->getNewsletterById($id);

        if (!$newsletter) {
            throw new UnprocessableEntityHttpException('Newsletter not found');
        }

        $escape = fn(string $value) => htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $subdomain = $escape($newsletter->getSubdomain());
        $instance = $escape($this->appConfig->getUrlApp());

        $response = <<<HTML
            <hyvor-post-form newsletter="{$subdomain}" instance="{$instance}"></hyvor-post-form>
            <script type="module" src="{$instance}/form/form.js"></script>
            HTML;

        return new Response($response, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function resolveNewsletter(?int $id, ?string $subdomain): ?Newsletter
    {
        if ($id !== null) {
            return $this->newsletterService->getNewsletterById($id);
        }

        return $this->newsletterService->getNewsletterBySubdomain((string)$subdomain);
    }
}
