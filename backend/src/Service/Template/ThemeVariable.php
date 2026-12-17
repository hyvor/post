<?php

namespace App\Service\Template;

/**
 * A variable a theme defines. Its value is chosen by the newsletter owner in the Console
 * and passed to the Twig template under the same $name.
 *
 * Types:
 *  - color: hex string
 *  - box_shadow: CSS box-shadow string
 *  - number: int|float (min, max, step, display: slider|input, unit: null|px). Rendered as "{value}{unit}".
 *  - text: string (textType: text|font). For font, the Console shows an email-safe font picker.
 *  - enum: one of $options
 */
final readonly class ThemeVariable implements \JsonSerializable
{
    public const string TYPE_COLOR = 'color';
    public const string TYPE_BOX_SHADOW = 'box_shadow';
    public const string TYPE_NUMBER = 'number';
    public const string TYPE_TEXT = 'text';
    public const string TYPE_ENUM = 'enum';

    /**
     * @param list<string> $options enum values
     */
    private function __construct(
        public string $name,
        public string $type,
        public string $label,
        public string $description,
        public string|int|float $default,
        public ?float $min = null,
        public ?float $max = null,
        public ?float $step = null,
        public string $display = 'input',
        public ?string $unit = null,
        public string $textType = 'text',
        public array $options = [],
    ) {
    }

    public static function color(string $name, string $label, string $description, string $default): self
    {
        return new self($name, self::TYPE_COLOR, $label, $description, $default);
    }

    public static function boxShadow(string $name, string $label, string $description, string $default): self
    {
        return new self($name, self::TYPE_BOX_SHADOW, $label, $description, $default);
    }

    public static function number(
        string $name,
        string $label,
        string $description,
        int|float $default,
        float $min,
        float $max,
        float $step = 1,
        string $display = 'slider',
        ?string $unit = null,
    ): self {
        return new self($name, self::TYPE_NUMBER, $label, $description, $default, $min, $max, $step, $display, $unit);
    }

    public static function text(string $name, string $label, string $description, string $default, string $textType = 'text'): self
    {
        return new self($name, self::TYPE_TEXT, $label, $description, $default, textType: $textType);
    }

    /**
     * @param list<string> $options
     */
    public static function enum(string $name, string $label, string $description, string $default, array $options): self
    {
        return new self($name, self::TYPE_ENUM, $label, $description, $default, options: $options);
    }

    public function withDefault(string|int|float $default): self
    {
        return new self(
            $this->name, $this->type, $this->label, $this->description, $default, $this->min, $this->max,
            $this->step, $this->display, $this->unit, $this->textType, $this->options,
        );
    }

    public function withDescription(string $description): self
    {
        return new self(
            $this->name, $this->type, $this->label, $description, $this->default, $this->min, $this->max,
            $this->step, $this->display, $this->unit, $this->textType, $this->options,
        );
    }

    /**
     * Returns the cleaned value, or null if $value is invalid for this variable.
     */
    public function sanitize(mixed $value): string|int|float|null
    {
        switch ($this->type) {
            case self::TYPE_COLOR:
                return is_string($value) && preg_match('/^#([0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) ? $value : null;
            case self::TYPE_NUMBER:
                if (!is_int($value) && !is_float($value)) {
                    return null;
                }
                if (($this->min !== null && $value < $this->min) || ($this->max !== null && $value > $this->max)) {
                    return null;
                }
                return $value;
            case self::TYPE_ENUM:
                return is_string($value) && in_array($value, $this->options, true) ? $value : null;
            default:
                // box_shadow, text: free text that ends up in inline styles
                if (!is_string($value) || $value === '' || strlen($value) > 500 || preg_match('/[<>{};]/', $value) === 1) {
                    return null;
                }
                return $value;
        }
    }

    /**
     * The value as used in Twig templates
     */
    public function toTemplateValue(string|int|float $value): string
    {
        if ($this->type === self::TYPE_NUMBER) {
            return $value . ($this->unit ?? '');
        }
        return (string)$value;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $data = [
            'name' => $this->name,
            'type' => $this->type,
            'label' => $this->label,
            'description' => $this->description,
            'default' => $this->default,
        ];

        if ($this->type === self::TYPE_NUMBER) {
            $data += ['min' => $this->min, 'max' => $this->max, 'step' => $this->step, 'display' => $this->display, 'unit' => $this->unit];
        }
        if ($this->type === self::TYPE_TEXT) {
            $data['text_type'] = $this->textType;
        }
        if ($this->type === self::TYPE_ENUM) {
            $data['options'] = $this->options;
        }

        return $data;
    }
}
