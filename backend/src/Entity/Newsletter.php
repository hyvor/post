<?php

namespace App\Entity;

use App\Entity\Meta\NewsletterMeta;
use App\Repository\NewsletterRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NewsletterRepository::class)]
#[ORM\Table(name: 'newsletters')]
class Newsletter
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id;

    #[ORM\Column(unique: true)]
    private string $subdomain;

    #[ORM\Column]
    private \DateTimeImmutable $created_at;

    #[ORM\Column]
    private \DateTimeImmutable $updated_at;

    #[ORM\Column]
    private ?string $created_by_source = null;

    #[ORM\Column]
    private int $organization_id;

    /**
     * legacy column, now newsletters are owned by organizations
     * however, we still save the user ID if it was created by a user session
     */
    #[ORM\Column]
    private ?int $user_id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $language_code = null;

    #[ORM\Column]
    private bool $is_rtl = false;

    #[ORM\Column(type: 'json_document', options: ['jsonb' => true, 'default' => '{"#type":"newsletters_meta"}'])]
    private NewsletterMeta $meta;

    /**
     * Slug of the active email theme (see ThemeService)
     */
    #[ORM\Column(length: 50, options: ['default' => 'hyvor-ish'])]
    private string $theme = 'hyvor-ish';

    /**
     * Values of the active theme's variables, keyed by variable name
     *
     * @var array<string, string|int|float>
     */
    #[ORM\Column(type: 'json', options: ['jsonb' => true, 'default' => '{}'])]
    private array $theme_variables = [];

    /**
     * @var string[]|null
     */
    #[ORM\Column(type: 'json')]
    private ?array $test_sent_emails = null;

    /**
     * @var array<string, string>
     */
    #[ORM\Column(type: 'json')]
    private array $metadata = [];

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setSubdomain(string $subdomain): static
    {
        $this->subdomain = $subdomain;

        return $this;
    }

    public function getSubdomain(): string
    {
        return $this->subdomain;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    public function getCreatedBySource(): ?string
    {
        return $this->created_by_source;
    }

    public function setCreatedBySource(?string $created_by_source): static
    {
        $this->created_by_source = $created_by_source;

        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }


    public function setUserId(?int $user_id): static
    {
        $this->user_id = $user_id;

        return $this;
    }

    public function getOrganizationId(): int
    {
        return $this->organization_id;
    }

    public function setOrganizationId(int $organization_id): static
    {
        $this->organization_id = $organization_id;

        return $this;
    }

    public function setMeta(NewsletterMeta $meta): static
    {
        $this->meta = $meta;

        return $this;
    }

    public function getTheme(): string
    {
        return $this->theme;
    }

    public function setTheme(string $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

    /**
     * @return array<string, string|int|float>
     */
    public function getThemeVariables(): array
    {
        return $this->theme_variables;
    }

    /**
     * @param array<string, string|int|float> $theme_variables
     */
    public function setThemeVariables(array $theme_variables): static
    {
        $this->theme_variables = $theme_variables;

        return $this;
    }

    public function getMeta(): NewsletterMeta
    {
        return $this->meta;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLanguageCode(): ?string
    {
        return $this->language_code;
    }

    public function setLanguageCode(?string $language_code): static
    {
        $this->language_code = $language_code;

        return $this;
    }

    public function isRtl(): bool
    {
        return $this->is_rtl;
    }

    public function setIsRtl(bool $is_rtl): static
    {
        $this->is_rtl = $is_rtl;

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getTestSentEmails(): ?array
    {
        return $this->test_sent_emails;
    }

    /**
     * @param string[]|null $test_sent_emails
     */
    public function setTestSentEmails(?array $test_sent_emails): static
    {
        $this->test_sent_emails = $test_sent_emails;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    /**
     * @param array<string, string> $metadata
     */
    public function setMetadata(array $metadata): static
    {
        $this->metadata = $metadata;

        return $this;
    }
}
