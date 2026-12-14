<?php

namespace App\Service\SendingProfile;

use App\Entity\Newsletter;
use App\Entity\SendingProfile;
use App\Entity\Domain;
use App\Entity\Issue;
use Doctrine\DBAL\LockMode;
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

    /**
     * Max sending profiles per newsletter (including the system profile).
     * The list endpoint is not paginated because of this limit.
     */
    public const MAX_SENDING_PROFILES = 100;

    public function __construct(
        private EntityManagerInterface   $em,
        private SendingProfileRepository $sendingProfileRepository,
        private AppConfig                $appConfig,
    )
    {
    }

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
        if ($system || !$flush) {
            // the newsletter is being created, so there is nothing to limit or lock
            return $this->buildSendingProfile(
                $newsletter, $customDomain, $fromEmail, $fromName, $replyToEmail,
                $brandName, $brandLogo, $brandUrl, $system, $flush,
            );
        }

        return $this->em->wrapInTransaction(function () use (
            $newsletter, $customDomain, $fromEmail, $fromName, $replyToEmail,
            $brandName, $brandLogo, $brandUrl
        ) {
            // serialize concurrent creations of the same newsletter so the limit holds
            $this->em->lock($newsletter, LockMode::PESSIMISTIC_WRITE);

            if ($this->getSendingProfilesCount($newsletter) >= self::MAX_SENDING_PROFILES) {
                throw new SendingProfileLimitException(self::MAX_SENDING_PROFILES);
            }

            return $this->buildSendingProfile(
                $newsletter, $customDomain, $fromEmail, $fromName, $replyToEmail,
                $brandName, $brandLogo, $brandUrl, false, true,
            );
        });
    }

    private function buildSendingProfile(
        Newsletter $newsletter,
        ?Domain    $customDomain,
        string     $fromEmail,
        ?string    $fromName,
        ?string    $replyToEmail,
        ?string    $brandName,
        ?string    $brandLogo,
        ?string    $brandUrl,
        bool       $system,
        bool       $flush,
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
    ): SendingProfile
    {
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

    public function deleteSendingProfile(SendingProfile $sendingProfile): void
    {
        $newsletter = $sendingProfile->getNewsletter();
        $system = $this->getSystemSendingProfileOfNewsletter($newsletter);

        // issues must always have a sending profile; fall back to the system one
        $this->em->createQueryBuilder()
            ->update(Issue::class, 'i')
            ->set('i.sending_profile', ':system')
            ->where('i.sending_profile = :profile')
            ->setParameter('system', $system)
            ->setParameter('profile', $sendingProfile)
            ->getQuery()
            ->execute();

        $this->em->remove($sendingProfile);

        if ($sendingProfile->getIsDefault()) {
            $profiles = $this->getSendingProfiles($newsletter);

            foreach ($profiles as $profile) {
                if ($profile->getId() !== $sendingProfile->getId()) {
                    $profile->setIsDefault(true);
                    $profile->setUpdatedAt($this->now());
                    $this->em->persist($profile);
                    break;
                }
            }
        }

        $this->em->flush();
    }

    /**
     * Deletes all sending profiles that use the given domain.
     * Called before the domain is deleted.
     */
    public function deleteSendingProfilesOfDomain(Domain $domain): void
    {
        $profiles = $this->sendingProfileRepository->findBy(['domain' => $domain], ['id' => 'ASC']);

        foreach ($profiles as $profile) {
            if ($profile->getIsSystem()) {
                continue;
            }
            $this->deleteSendingProfile($profile);
        }
    }

    public function setSendingProfileToEmail(Email $email, SendingProfile $sendingProfile): Email
    {
        $from = $sendingProfile->getFromEmail();
        $fromName = $sendingProfile->getFromName() ?? $sendingProfile->getNewsletter()->getName();
        $replyTo = $sendingProfile->getReplyToEmail();

        $email->from(new Address($from, $fromName));

        if ($replyTo) {
            $email->replyTo($replyTo);
        }

        return $email;
    }
}
