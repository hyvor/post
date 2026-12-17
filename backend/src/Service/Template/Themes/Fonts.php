<?php

namespace App\Service\Template\Themes;

use App\Service\Newsletter\NewsletterDefaults;

/**
 * Email-safe font stacks used as theme defaults.
 * Keep in sync with emailSafeFonts in the Console (email-design/design.ts) so the font picker shows their names.
 */
final class Fonts
{
    public const string SYSTEM = NewsletterDefaults::TEMPLATE_FONT_FAMILY;
    public const string ARIAL = 'Arial, Helvetica, sans-serif';
    public const string HELVETICA = 'Helvetica, Arial, sans-serif';
    public const string VERDANA = 'Verdana, Geneva, sans-serif';
    public const string GEORGIA = 'Georgia, Times, serif';
    public const string TIMES = "'Times New Roman', Times, serif";
    public const string PALATINO = "Palatino, 'Palatino Linotype', 'Book Antiqua', serif";
    public const string TREBUCHET = "'Trebuchet MS', Helvetica, sans-serif";
    public const string COURIER = "'Courier New', Courier, monospace";
}
