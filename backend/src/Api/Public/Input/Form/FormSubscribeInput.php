<?php

namespace App\Api\Public\Input\Form;

use Symfony\Component\Validator\Constraints as Assert;

class FormSubscribeInput
{

    #[Assert\When(
        expression: 'this.newsletter_id === null',
        constraints: [
            new Assert\NotBlank(),
        ]
    )]
    public ?string $newsletter_subdomain = null;

    #[Assert\When(
        expression: 'this.newsletter_subdomain === null',
        constraints: [
            new Assert\NotBlank(),
        ]
    )]
    public ?int $newsletter_id = null;

    #[Assert\NotBlank]
    #[Assert\Email(message: 'The email {{ value }} is not a valid email address.')]
    public string $email;

    /**
     * List IDs or names. Use this for custom forms.
     * One of lists or list_ids is required.
     *
     * @var (int|string)[]|null
     */
    #[Assert\When(
        expression: 'this.list_ids === null',
        constraints: [
            new Assert\NotBlank(message: 'You must select at least one list.'),
        ]
    )]
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Type(['int', 'string']),
    ])]
    public ?array $lists = null;

    /**
     * List IDs. Used by the built-in form. Prefer `lists`.
     *
     * @var int[]|null $list_ids
     */
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Type('int'),
    ])]
    public ?array $list_ids = null;

}
