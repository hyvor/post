<?php

namespace App\Command\Dev;

use App\Entity\Type\IssueStatus;
use App\Entity\Type\RelayDomainStatus;
use App\Entity\Type\SendStatus;
use App\Entity\Type\SubscriberStatus;
use App\Entity\Type\UserRole;
use App\Service\AppConfig;
use App\Service\Content\ContentDefaultStyle;
use App\Service\Template\HtmlTemplateRenderer;
use App\Tests\Factory\DomainFactory;
use App\Tests\Factory\IssueFactory;
use App\Tests\Factory\NewsletterListFactory;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendFactory;
use App\Tests\Factory\SendingProfileFactory;
use App\Tests\Factory\SubscriberFactory;
use App\Tests\Factory\SubscriberMetadataDefinitionFactory;
use App\Tests\Factory\UserFactory;
use Hyvor\Internal\Sudo\SudoUserFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @codeCoverageIgnore
 */
#[AsCommand(
    name: 'dev:seed',
    description: 'Seeds the database with test data for development purposes.'
)]
class DevSeedCommand extends Command
{

    public function __construct(
        private KernelInterface $kernel,
        private ContentDefaultStyle $contentDefaultStyle,
        private HtmlTemplateRenderer $htmlEmailTemplateRenderer,
        private AppConfig $appConfig,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $env = $this->kernel->getEnvironment();
        if ($env !== 'dev' && $env !== 'test') {
            $output->writeln('<error>This command can only be run in the dev and test environments.</error>');
            return Command::FAILURE;
        }

        SudoUserFactory::createOne([
            'user_id' => 1,
        ]);

        $domainVerified = DomainFactory::createOne([
            'user_id' => 1,
            'domain' => 'example.com',
            'organization_id' => 1,
            'relay_status' => RelayDomainStatus::ACTIVE,
        ]);

        DomainFactory::createOne([
            'user_id' => 1,
            'domain' => 'notverified.com',
            'organization_id' => 1,
            'relay_status' => RelayDomainStatus::PENDING,
        ]);

        // domains to test the relay check states (last checked + error message)
        $relayStates = [
            // never checked yet
            ['pending-new.example.test', RelayDomainStatus::PENDING, null, null],
            // checked, no error
            ['pending-checked.example.test', RelayDomainStatus::PENDING, '-10 minutes', null],
            // checked, short error
            ['pending-error.example.test', RelayDomainStatus::PENDING, '-2 hours', 'DKIM TXT record not found'],
            // checked, long error (to test truncation + tooltip)
            [
                'warning-error.example.test',
                RelayDomainStatus::WARNING,
                '-1 day',
                'DKIM TXT record value does not match the expected value. Make sure the full value is copied without extra quotes or spaces, then wait for DNS propagation.',
            ],
            ['suspended.example.test', RelayDomainStatus::SUSPENDED, '-3 days', 'Domain suspended due to high bounce rate'],
        ];
        foreach ($relayStates as [$name, $status, $checkedAt, $error]) {
            DomainFactory::createOne([
                'user_id' => 1,
                'organization_id' => 1,
                'domain' => $name,
                'relay_status' => $status,
                'relay_last_checked_at' => $checkedAt ? new \DateTimeImmutable($checkedAt) : null,
                'relay_error_message' => $error,
            ]);
        }

        // more domains to test search and pagination (mostly verified, a few not)
        $statuses = [
            RelayDomainStatus::ACTIVE,
            RelayDomainStatus::ACTIVE,
            RelayDomainStatus::ACTIVE,
            RelayDomainStatus::WARNING,
            RelayDomainStatus::PENDING,
        ];
        foreach (range(1, 20) as $i) {
            DomainFactory::createOne([
                'user_id' => 1,
                'organization_id' => 1,
                'domain' => sprintf('domain-%02d.example.test', $i),
                'relay_status' => $statuses[($i - 1) % count($statuses)],
            ]);
        }

        $newsletter = NewsletterFactory::createOne([
            'name' => 'Test Newsletter',
            'subdomain' => 'test',
            'organization_id' => 1,
        ]);

        $sendingProfile = SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'domain' => null,
            'from_email' => 'test@' . $this->appConfig->getSystemMailDomain(),
            'is_system' => true,
            'is_default' => true,
        ]);
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'domain' => $domainVerified,
            'from_email' => 'supun@example.com',
        ]);
        SendingProfileFactory::createOne([
            'newsletter' => $newsletter,
            'domain' => $domainVerified,
            'from_email' => 'ishini@example.com',
            'brand_logo' => "https://picsum.photos/150/40", // full logo
            'brand_name' => null,
        ]);

        SubscriberMetadataDefinitionFactory::createOne([
            'newsletter' => $newsletter,
            'key' => 'name',
            'name' => 'Name',
        ]);

        $user = UserFactory::createOne([
            'hyvor_user_id' => 1,
            'newsletter' => $newsletter,
            'role' => UserRole::OWNER,
        ]);

        $list1 = NewsletterListFactory::createOne([
            'newsletter' => $newsletter,
            'name' => 'PHP',
            'description' => 'Get the latest PHP news',
        ]);
        $list2 = NewsletterListFactory::createOne([
            'newsletter' => $newsletter,
            'name' => 'Typescript',
            'description' => 'Get the latest Typescript news',
        ]);

        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'supun@hyvor.com',
            'lists' => [$list1, $list2],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        SubscriberFactory::createOne([
            'newsletter' => $newsletter,
            'email' => 'ishini@hyvor.com',
            'lists' => [$list1, $list2],
            'status' => SubscriberStatus::SUBSCRIBED,
        ]);
        $subscribers = SubscriberFactory::createMany(30, [
            'newsletter' => $newsletter,
            'lists' => [$list1, $list2],
        ]);

        IssueFactory::createMany(30, ['newsletter' => $newsletter]);

        // sent issues with stats (30 sends each) to test the results column in the issues list
        // [subject, delivered, bounced, unsubscribed]
        $sentIssues = [
            ['Healthy issue (all delivered)', 30, 0, 0],
            ['Some unsubscribes', 29, 0, 3],
            ['Bounce rate warning (>= 2%)', 28, 1, 0],
            ['Bounce rate error (>= 5%)', 25, 3, 1],
            ['Nothing delivered yet', 0, 0, 0],
        ];
        $now = new \DateTimeImmutable();
        foreach ($sentIssues as $i => [$subject, $delivered, $bounced, $unsubscribed]) {
            $issue = IssueFactory::createOne([
                'subject' => $subject,
                'newsletter' => $newsletter,
                'status' => IssueStatus::SENT,
                'sending_profile' => $sendingProfile,
                'total_sendable' => 30,
                'sent_at' => $now->modify('-' . ($i + 1) . ' days'),
                'updated_at' => $now->modify('-' . ($i + 1) . ' days'),
            ]);

            foreach ($subscribers as $index => $subscriber) {
                $isBounced = $index >= $delivered && $index < $delivered + $bounced;
                $isDelivered = $index < $delivered;

                SendFactory::createOne([
                    'newsletter' => $newsletter,
                    'issue' => $issue,
                    'subscriber' => $subscriber,
                    'email' => $subscriber->getEmail(),
                    'status' => SendStatus::SENT,
                    'sent_at' => $now,
                    'delivered_at' => $isDelivered ? $now : null,
                    'bounced_at' => $isBounced ? $now : null,
                    'unsubscribe_at' => ($isDelivered && $index < $unsubscribed) ? $now : null,
                    // one complaint on the "bounce rate error" issue (3.3% > 0.5%)
                    'complained_at' => ($subject === 'Bounce rate error (>= 5%)' && $index === 0) ? $now : null,
                ]);
            }
        }

        $draftIssue = IssueFactory::createOne([
            'subject' => 'Content Style Guide',
            'newsletter' => $newsletter,
            'status' => IssueStatus::DRAFT,
            'content' => $this->contentDefaultStyle->json(),
            'sending_profile' => $sendingProfile,
        ]);
        $draftIssue->setHtml($this->htmlEmailTemplateRenderer->renderFromIssue($draftIssue));

        $output->writeln('<info>Database seeded with test data.</info>');

        return Command::SUCCESS;
    }

}
