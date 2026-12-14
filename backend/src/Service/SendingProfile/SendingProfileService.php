<?php

namespace App\Service\SendingProfile;

use App\Entity\Issue;
use App\Entity\Newsletter;
use App\Entity\SendingProfile;
use App\Entity\Domain;
use App\Entity\Type\IssueStatus;
use App\Repository\SendingProfileRepository;
use App\Service\AppConfig;
use App\Service\SendingProfile\Dto\UpdateSendingProfileDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class SendingProfileService
{
    use ClockAwareTrait;

    public const MAX_SENDING_PROFILES = 100;

    public function __construct(
        private EntityManagerInterface   $em,
        private SendingProfileRepository $sendingProfileRepository,
        private AppConfig                $appConfig,
    ) {}

    /**
     * @return array<int, SendingProfile>
     */
    public function getSendingProfiles(Newsletter $newsletter): array
    {
        return $this->sendingProfileRepository->findBy(['newsletter' => $newsletter], ['id' => 'ASC']);
    }

    public function getSendingProfilesCount(Newsletter $newsletter): int
    {
        return $this->sendingProfileRepository->count(['newsletter' => $newsletter]);
    }

    public function getSendingProfileOfNewsletterById(Newsletter $newsletter, int $id): ?SendingProfile
    {
        return $this->sendingProfileRepository->findOneBy([
            'id' => $id,
            'newsletter' => $newsletter,
        ]);
    }

    public function createSendingProfile(
        Newsletter $newsletter,
        ?Domain    $customDomain,
        string     $fromEmail,
        ?string    $fromName = null,
        ?string    $replyToEmail = null,
        ?string    $brandName = null,
        ?string    $brandLogo = null,
        ?string    $brandUrl = null,
        bool       $system = false,
        bool       $flush = true,
    ): SendingProfile
    {
        $sendingProfile = new SendingProfile();
        $sendingProfile->setCreatedAt($this->now());
        $sendingProfile->setUpdatedAt($this->now());
        $sendingProfile->setNewsletter($newsletter);
        $sendingProfile->setDomain($customDomain);
        $sendingProfile->setFromEmail($fromEmail);
        $sendingProfile->setFromName($fromName);
        $sendingProfile->setReplyToEmail($replyToEmail);
        $sendingProfile->setBrandName($brandName);
        $sendingProfile->setBrandLogo($brandLogo);
        $sendingProfile->setBrandUrl($brandUrl);
        $sendingProfile->setIsDefault($this->getSendingProfilesCount($newsletter) === 0);
        $sendingProfile->setIsSystem($system);

        $this->em->persist($sendingProfile);
        if ($flush) {
            $this->em->flush();
        }

        return $sendingProfile;
    }

    public function updateSendingProfile(
        SendingProfile          $sendingProfile,
        UpdateSendingProfileDto $updates
    ): SendingProfile {
        if ($updates->has('fromEmail')) {
            $sendingProfile->setFromEmail($updates->fromEmail);
        }

        if ($updates->has('fromName')) {
            $sendingProfile->setFromName($updates->fromName);
        }

        if ($updates->has('replyToEmail')) {
            $sendingProfile->setReplyToEmail($updates->replyToEmail);
        }

        if ($updates->has('brandName')) {
            $sendingProfile->setBrandName($updates->brandName);
        }

        if ($updates->has('brandLogo')) {
            $sendingProfile->setBrandLogo($updates->brandLogo);
        }

        if ($updates->has('brandUrl')) {
            $sendingProfile->setBrandUrl($updates->brandUrl);
        }

        if ($updates->has('customDomain')) {
            $sendingProfile->setDomain($updates->customDomain);
        }

        if ($updates->has('isDefault')) {
            // only true is supported
            assert($updates->isDefault === true);
            $sendingProfile->setIsDefault($updates->isDefault);

            $currentDefaultSendingProfile = $this->getCurrentDefaultSendingProfileOfNewsletter(
                $sendingProfile->getNewsletter()
            );

            $currentDefaultSendingProfile->setIsDefault(false);
            $currentDefaultSendingProfile->setUpdatedAt($this->now());
        }

        $sendingProfile->setUpdatedAt($this->now());

        $this->em->flush();
        return $sendingProfile;
    }

    public function getCurrentDefaultSendingProfileOfNewsletter(Newsletter $newsletter): SendingProfile
    {
        $default = $this->sendingProfileRepository->findOneBy([
            'newsletter' => $newsletter,
            'is_default' => true
        ]);

        if ($default === null) {
            // this should not happen, but in case it does, we return the system profile
            return $this->getSystemSendingProfileOfNewsletter($newsletter);
        }

        return $default;
    }

    public function getSystemSendingProfileOfNewsletter(Newsletter $newsletter): SendingProfile
    {
        $system = $this->sendingProfileRepository->findOneBy([
            'newsletter' => $newsletter,
            'is_system' => true
        ]);
        assert($system !== null, 'System sending profile must exist');
        return $system;
    }

    public function getDefaultEmailAddressOfNewsletterWithFallback(Newsletter $newsletter): string
    {
        $sendingProfile = $this->getCurrentDefaultSendingProfileOfNewsletter($newsletter);
        return $sendingProfile->getFromEmail();
    }

    public function getSystemAddressOfNewsletter(Newsletter $newsletter): string
    {
        return sprintf(
            "%s@%s",
            $newsletter->getSubdomain(),
            $this->appConfig->getSystemMailDomain()
        );
    }

    /**
     * Sent issues keep their snapshot of the profile (sending_profile_id becomes NULL via ON DELETE SET NULL).
     * Issues that have not been sent yet are moved to the default profile.
     * If the deleted profile was the default, the first remaining profile becomes the default.
     */
    public function deleteSendingProfile(SendingProfile $sendingProfile): void
    {
        assert(!$sendingProfile->getIsSystem(), 'System sending profile cannot be deleted');

        $newsletter = $sendingProfile->getNewsletter();

        if ($sendingProfile->getIsDefault()) {
            $newDefault = $this->getSystemSendingProfileOfNewsletter($newsletter);
            foreach ($this->getSendingProfiles($newsletter) as $profile) {
                if ($profile->getId() !== $sendingProfile->getId()) {
                    $newDefault = $profile;
                    break;
                }
            }
            $newDefault->setIsDefault(true);
            $newDefault->setUpdatedAt($this->now());
        } else {
            $newDefault = $this->getCurrentDefaultSendingProfileOfNewsletter($newsletter);
        }

        $this->em->createQueryBuilder()
            ->update(Issue::class, 'i')
            ->set('i.sending_profile', ':to')
            ->where('i.sending_profile = :from')
            ->andWhere('i.status IN (:statuses)')
            ->setParameter('to', $newDefault)
            ->setParameter('from', $sendingProfile)
            ->setParameter('statuses', [IssueStatus::DRAFT->value, IssueStatus::SCHEDULED->value])
            ->getQuery()
            ->execute();

        $this->em->remove($sendingProfile);
        $this->em->flush();
    }

    /**
     * @return array<int, SendingProfile>
     */
    public function getSendingProfilesOfDomain(Domain $domain): array
    {
        return $this->sendingProfileRepository->findBy(['domain' => $domain], ['id' => 'ASC']);
    }

    /**
     * Saves the issue's current sending profile on the issue, right before it is sent.
     * Does not flush.
     */
    public function snapshotSenderToIssue(Issue $issue): void
    {
        $sender = $this->getSenderOfIssue($issue);

        $issue->setFromEmail($sender->fromEmail);
        $issue->setFromName($sender->fromName);
        $issue->setReplyToEmail($sender->replyToEmail);
        $issue->setBrandName($sender->brandName);
        $issue->setBrandLogo($sender->brandLogo);
        $issue->setBrandUrl($sender->brandUrl);
    }

    /**
     * The snapshot for sent issues, the live sending profile otherwise.
     */
    public function getSenderOfIssue(Issue $issue): Sender
    {
        $snapshot = Sender::fromIssueSnapshot($issue);
        if ($snapshot !== null) {
            return $snapshot;
        }

        $sendingProfile = $issue->getSendingProfile()
            // should not happen: unsent issues are moved to the default profile when theirs is deleted
            ?? $this->getCurrentDefaultSendingProfileOfNewsletter($issue->getNewsletter());

        return Sender::fromSendingProfile($sendingProfile);
    }

    public function setSendingProfileToEmail(Email $email, SendingProfile $sendingProfile): Email
    {
        return $this->setSenderToEmail($email, Sender::fromSendingProfile($sendingProfile), $sendingProfile->getNewsletter());
    }

    public function setSenderToEmail(Email $email, Sender $sender, Newsletter $newsletter): Email
    {
        $email->from(new Address($sender->fromEmail, $sender->fromName ?? $newsletter->getName()));

        if ($sender->replyToEmail) {
            $email->replyTo($sender->replyToEmail);
        }

        return $email;
    }
}
