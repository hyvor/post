<?php

namespace App\Api\Local;

use App\Entity\Issue;
use App\Entity\Newsletter;
use App\Entity\Type\SubscriberStatus;
use App\Service\Content\ContentDefaultStyle;
use App\Service\Content\ContentService;
use App\Service\Newsletter\NewsletterService;
use App\Service\Template\HtmlTemplateRenderer;
use App\Service\Template\TemplateService;
use App\Service\Template\ThemeService;
use App\Service\Template\TemplateVariableService;
use App\Tests\Factory\NewsletterFactory;
use App\Tests\Factory\SendFactory;
use App\Tests\Factory\SubscriberFactory;
use Doctrine\ORM\EntityManagerInterface;
use Hyvor\Internal\Component\InstanceUrlResolver;
use Hyvor\Internal\InternalConfig;
use Hyvor\Internal\Internationalization\StringsFactory;
use Hyvor\Internal\Util\Crypt\Encryption;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockAwareTrait;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * @codeCoverageIgnore
 */
class TemplateController extends AbstractController
{
    use ClockAwareTrait;

    public function __construct(
        private HtmlTemplateRenderer    $renderer,
        private EntityManagerInterface  $em,
        private ContentService          $contentService,
        #[Autowire('%kernel.project_dir%')]
        private string                  $projectDir,
        private readonly Environment    $mailTemplate,
        private readonly StringsFactory $stringsFactory,
        private Encryption              $encryption,
        private TemplateService         $templateService,
        private TemplateVariableService $templateVariableService,
        private HtmlTemplateRenderer    $htmlTemplateRenderer,
        private InstanceUrlResolver     $instanceUrlResolver,
        private InternalConfig          $internalConfig,
        private NewsletterService       $newsletterService,
        private ThemeService            $themeService,
    )
    {
    }

    /**
     * Theme debugger: /api/local/themes?theme=minimal
     */
    #[Route('/themes', methods: 'GET')]
    public function themes(\Symfony\Component\HttpFoundation\Request $request): Response
    {
        $themes = $this->themeService->all();
        $current = $this->themeService->get((string)$request->query->get('theme', '')) ?? $themes[0];
        $dark = $request->query->get('bg') === 'dark';
        $width = (int)$request->query->get('width', 700);

        $links = '';
        foreach ($themes as $t) {
            $active = $t->slug === $current->slug ? 'background:#111;color:#fff;' : '';
            $links .= sprintf(
                '<a href="?theme=%s&width=%d" style="%s">%s</a>',
                $t->slug, $width, $active, htmlspecialchars($t->name)
            );
        }
        $widths = '';
        foreach ([375 => 'Mobile', 700 => 'Desktop'] as $w => $label) {
            $widths .= sprintf('<a href="?theme=%s&width=%d" style="%s">%s</a>', $current->slug, $w, $w === $width ? 'background:#111;color:#fff;' : '', $label);
        }
        $unused = implode(', ', array_map(fn($v) => $v->name, $current->variables));

        $html = sprintf(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Themes</title><style>
            body{margin:0;font-family:system-ui,sans-serif;background:#e5e7eb;color:#111}
            header{background:#fff;padding:12px 20px;display:flex;gap:24px;flex-wrap:wrap;align-items:center;border-bottom:1px solid #d1d5db}
            nav{display:flex;gap:6px} nav a{padding:6px 12px;border:1px solid #d1d5db;border-radius:6px;text-decoration:none;color:#111;font-size:14px}
            .info{font-size:13px;color:#4b5563} main{display:flex;justify-content:center;padding:20px}
            iframe{border:0;background:#fff;height:calc(100vh - 140px);width:%dpx;max-width:100%%;box-shadow:0 2px 12px #0002}
            </style></head><body><header><nav>%s</nav><nav>%s</nav>
            <div class="info"><strong>%s</strong>: %s<br>Variables: %s</div></header>
            <main><iframe src="/api/local/themes/%s/render"></iframe></main></body></html>',
            $width, $links, $widths,
            htmlspecialchars($current->name), htmlspecialchars($current->description),
            htmlspecialchars($unused), $current->slug
        );

        return new Response($html);
    }

    #[Route('/themes/{slug}/render', methods: 'GET')]
    public function themeRender(string $slug): Response
    {
        $theme = $this->themeService->get($slug);
        if ($theme === null) {
            return new Response('Unknown theme', 404);
        }

        $newsletter = $this->em->getRepository(Newsletter::class)->find(1);
        assert($newsletter !== null);
        $newsletter->getMeta()->address = '10 Rue de Penthievre, 75008 Paris, France';

        $variables = $this->templateVariableService->variablesFromNewsletter($newsletter);
        $this->templateVariableService->applyTheme($variables, $theme, []);
        $variables->subject = ContentDefaultStyle::SUBJECT;
        $variables->unsubscribe_url = $this->newsletterService->getArchiveUrl($newsletter) . '/unsubscribe?token=preview';
        $variables->content = $this->contentService->getHtmlFromJson(
            $this->contentService->getJsonFromHtml(
                (string)file_get_contents($this->projectDir . '/templates/newsletter/content-styles.html')
            ),
            $variables
        );

        return new Response($this->renderer->render($this->themeService->read($theme), $variables));
    }

    #[Route('/template/basic', methods: 'GET')]
    public function basicTemplate(): Response
    {
        $newsletter = $this->em->getRepository(Newsletter::class)->find(1);
        assert($newsletter !== null);
        $meta = $newsletter->getMeta();
        $meta->address = '10 Rue de Penthievre, 75008 Paris, France';
        //$meta->unsubscribe_text = 'Unsubscribe.';

        $subject = ContentDefaultStyle::SUBJECT;
        $content = (string)file_get_contents($this->projectDir . '/templates/newsletter/content-styles.html');

        $json = $this->contentService->getJsonFromHtml($content);

        $issue = new Issue();
        $issue->setNewsletter($newsletter);
        $issue->setContent($json);
        $issue->setSubject($subject);
        $html = $this->renderer->renderFromIssue($issue);

        return new Response($html);
    }

    #[Route('/template/approval', methods: 'GET')]
    public function approvalTemplate(): Response
    {
        $strings = $this->stringsFactory->create();

        $mail = $this->mailTemplate->render('mail/approval.html.twig', [
                'component' => 'post',
                'strings' => [
                    'greeting' => $strings->get('mail.common.greeting', ['name' => "User"]),
                    'subject' => $strings->get('mail.approval.subject', ['status' => "approved"]),
                    'body' => $strings->get('mail.approval.bodyApproved'),
                    'reason' => $strings->get('mail.approval.reason', ['reason' => 'public note']),
                    'footerText' => $strings->get('mail.approval.footerText'),
                ]
            ]
        );
        return new Response($mail);
    }


    #[Route('/template/confirm-subscription', methods: 'GET')]
    public function confirmSubscriptionTemplate(): Response
    {
        $subscriber = SubscriberFactory::createOne([
            'newsletter' => NewsletterFactory::createOne(['name' => 'Test Newsletter']),
            'status' => SubscriberStatus::PENDING
        ]);

        $data = [
            'subscriber_id' => $subscriber->getId(),
            'expires_at' => $this->now()->add(new \DateInterval('P1D'))->format('Y-m-d H:i:s'),
        ];

        $token = $this->encryption->encrypt($data);

        $strings = $this->stringsFactory->create();

        $subject = $strings->get('mail.subscriberConfirmation.heading');

        $newsletter = $subscriber->getNewsletter();

        $variables = $this->templateVariableService->variablesFromNewsletter($newsletter);

        $variables->subject = $subject;
        $content = (string)json_encode([
            'type' => 'doc',
            'content' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Hey 👋,',
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Thank you for subscribing to ' . $newsletter->getName() . '! To confirm your subscription and start receiving updates, please click the button below.',
                        ],
                    ],
                ],
                [
                    'type' => 'button',
                    'attrs' => [
                        'href' => $this->instanceUrlResolver->publicUrlOf($this->internalConfig->getComponent()) . "/api/public/subscriber/confirm?token=" . $token,
                        'text' => $strings->get('mail.subscriberConfirmation.buttonText'),
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'If you did not request or expect this invitation, you can safely ignore this email.',
                        ],
                    ],
                ],
            ],
        ]);

        $variables->content = $this->contentService->getHtmlFromJson($content);
        $template = $this->templateService->getTemplateStringFromNewsletter($subscriber->getNewsletter());

        return new Response($this->htmlTemplateRenderer->render($template, $variables));
    }

    #[Route('temp/unsubscribe-link', methods: 'GET')]
    public function getUnsubscribeLink(): Response
    {
        $newsletter = $this->em->getRepository(Newsletter::class)->find(1);

        $send = SendFactory::createOne([
            'newsletter' => $newsletter
        ]);

        return new Response($this->newsletterService->getArchiveUrl($send->getNewsletter()) . '/unsubscribe?token=' . $this->encryption->encrypt($send->getId()));
    }

}
