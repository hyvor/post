<?php

namespace App\Service\Issue;

use App\Entity\Issue;
use App\Entity\NewsletterList;
use App\Entity\Newsletter;
use App\Entity\Type\IssueStatus;
use App\Service\Domain\DomainService;
use App\Service\Issue\Dto\UpdateIssueDto;
use App\Service\NewsletterList\NewsletterListService;
use App\Service\SendingProfile\SendingProfileService;
use App\Service\User\UserService;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Uid\Uuid;

class IssueService
{

    use ClockAwareTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private DomainService          $domainService,
        private UserService            $userService,
        private NewsletterListService  $newsletterListService,
        private SendingProfileService  $sendingProfileService,
        private EmailSenderService     $emailSenderService,
    ) {}

    public function getIssueByNewsletterAndId(Newsletter $newsletter, int $id): ?Issue
    {
        return $this->em->getRepository(Issue::class)->findOneBy(['id' => $id, 'newsletter' => $newsletter]);
    }

    public function getIssueByUuid(string $uuid): ?Issue
    {
        return $this->em->getRepository(Issue::class)->findOneBy(['uuid' => $uuid]);
    }

    public function createIssueDraft(Newsletter $newsletter): Issue
    {
        $lists = $this->newsletterListService->getListsOfNewsletter($newsletter);
        $listIds = array_map(fn(NewsletterList $list) => $list->getId(), $lists);
        $sendingProfile = $this->sendingProfileService->getCurrentDefaultSendingProfileOfNewsletter($newsletter);

        $issue = new Issue()
            ->setNewsletter($newsletter)
            ->setUuid(Uuid::v4())
            ->setStatus(IssueStatus::DRAFT)
            ->setSendingProfile($sendingProfile)
            ->setListids($listIds)
            ->setCreatedAt($this->now())
            ->setUpdatedAt($this->now());

        $this->em->persist($issue);
        $this->em->flush();

        return $issue;
    }

    public function updateIssue(Issue $issue, UpdateIssueDto $updates): Issue
    {
        if ($updates->has('subject')) {
            $issue->setSubject($updates->subject);
        }

        if ($updates->has('content')) {
            $issue->setContent($updates->content);
        }

        if ($updates->has('sendingProfile')) {
            $issue->setSendingProfile($updates->sendingProfile);
        }

        if ($updates->has('status')) {
            $issue->setStatus($updates->status);

            if ($updates->status === IssueStatus::SENDING) {
                // freeze the sender, so that later edits/deletion of the profile do not change sent issues
                $this->sendingProfileService->snapshotSenderToIssue($issue);
            }
        }

        if ($updates->has('lists')) {
            $issue->setListids($updates->lists);
        }

        if ($updates->has('html')) {
            $issue->setHtml($updates->html);
        }

        if ($updates->has('text')) {
            $issue->setText($updates->text);
        }

        if ($updates->has('sendingAt')) {
            $issue->setSendingAt($updates->sendingAt);
        }

        if ($updates->has('totalSendable')) {
            $issue->setTotalSendable($updates->totalSendable);
        }

        if ($updates->has('sentAt')) {
            $issue->setSentAt($updates->sentAt);
        }

        $issue->setUpdatedAt($this->now());

        $this->em->persist($issue);
        $this->em->flush();

        return $issue;
    }

    /**
     * @return Issue[]
     */
    public function getIssuesGlobal(
        ?int         $newsletterId,
        ?IssueStatus $status,
        int          $limit,
        int          $offset,
    ): array
    {
        $qb = $this->em->createQueryBuilder()
            ->select('i', 'n')
            ->from(Issue::class, 'i')
            ->join('i.newsletter', 'n')
            ->orderBy('i.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($newsletterId) {
            $qb->andWhere('n.id = :newsletterId')
                ->setParameter('newsletterId', $newsletterId);
        }

        if ($status) {
            $qb->andWhere('i.status = :status')
                ->setParameter('status', $status);
        }

        /** @var Issue[] */
        return $qb->getQuery()->getResult();
    }

    public function getIssueGlobal(int $id): ?Issue
    {
        /** @var Issue|null */
        return $this->em->createQueryBuilder()
            ->select('i', 'n')
            ->from(Issue::class, 'i')
            ->join('i.newsletter', 'n')
            ->andWhere('i.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return ArrayCollection<int, Issue>
     */
    public function getIssues(
        Newsletter $newsletter,
        int $limit,
        int $offset,
        ?IssueStatus $status = null,
        ?string $search = null,
    ): ArrayCollection {
        $qb = $this->em->getRepository(Issue::class)
            ->createQueryBuilder('i')
            ->where('i.newsletter = :newsletter')
            ->setParameter('newsletter', $newsletter)
            ->orderBy('i.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($status !== null) {
            $qb->andWhere('i.status = :status')->setParameter('status', $status);
        }

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('LOWER(i.subject) LIKE :search')
                ->setParameter(
                    'search',
                    '%' . addcslashes(mb_strtolower(trim($search)), '%_\\') . '%'
                );
        }

        /** @var Issue[] $issues */
        $issues = $qb->getQuery()->getResult();

        return new ArrayCollection($issues);
    }

    /**
     * @return array<string, int> issue counts by status (every status is present)
     */
    public function getIssueCountsByStatus(Newsletter $newsletter): array
    {
        /** @var array<array{status: IssueStatus, count: scalar}> $rows */
        $rows = $this->em->getRepository(Issue::class)
            ->createQueryBuilder('i')
            ->select('i.status AS status', 'COUNT(i.id) AS count')
            ->where('i.newsletter = :newsletter')
            ->setParameter('newsletter', $newsletter)
            ->groupBy('i.status')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach (IssueStatus::cases() as $status) {
            $counts[$status->value] = 0;
        }

        foreach ($rows as $row) {
            $counts[$row['status']->value] = (int)$row['count'];
        }

        return $counts;
    }

    public function deleteIssue(Issue $issue): void
    {
        $this->em->remove($issue);
        $this->em->flush();
    }

    /**
     * @param string[] $emails
     */
    public function isTestEmailAllowed(Issue $issue, array $emails): bool
    {
        $newsletter = $issue->getNewsletter();

        $verifiedDomains = array_map(
            fn($domain) => $domain->getDomain(),
            $this->domainService->getVerifiedDomainsByOrganizationId($newsletter->getOrganizationId())
        );
        $newsletterUserEmails = $this->userService->getNewsletterUserEmails($newsletter);

        foreach ($emails as $email) {

            $parts = explode('@', $email);
            $emailDomain = $parts[1];

            if (!in_array($emailDomain, $verifiedDomains) && !in_array($email, $newsletterUserEmails)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string[] $emails
     */
    public function sendTestEmails(Issue $issue, array $emails): int
    {
        $testSentEmails = [];
        $testEmailCount = 0;

        foreach ($emails as $email) {
            try {
                $this->emailSenderService->send($issue, email: $email);
                $testEmailCount++;
            } catch (\Exception) {
                continue;
            }
            $testSentEmails[] = $email;
        }

        $issue->setTestEmailsSent($issue->getTestEmailsSent() + $testEmailCount);
        $this->em->persist($issue);

        $newsletter = $issue->getNewsletter();
        $newsletter->setTestSentEmails($testSentEmails);
        $this->em->persist($newsletter);

        $this->em->flush();

        return count($testSentEmails);
    }
}
