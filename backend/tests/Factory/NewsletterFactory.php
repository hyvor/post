<?php

namespace App\Tests\Factory;

use App\Entity\Meta\NewsletterMeta;
use App\Entity\Newsletter;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

/**
 * @extends PersistentObjectFactory<Newsletter>
 */
final class NewsletterFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct() {}

    public static function class(): string
    {
        return Newsletter::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'subdomain' => self::faker()->unique()->userName(),
            'created_at' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'name' => self::faker()->name(),
            'updated_at' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
            'user_id' => self::faker()->randomNumber(),
            'organization_id' => self::faker()->randomNumber(),
            'meta' => new NewsletterMeta(),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    protected function initialize(): static
    {
        return $this // ->afterInstantiate(function(Newsletter $newsletter): void {})
        ;
    }
}
