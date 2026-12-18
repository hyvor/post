<?php

namespace App\Command\Theme;

use App\Entity\Newsletter;
use App\Service\Template\ThemeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * One-off: moves the old global template settings (newsletter meta template_*) to the
 * theme_variables column. All existing newsletters use the default (HYVOR-ish) theme.
 * The meta values are left untouched, so the command is safe to re-run.
 *
 * @codeCoverageIgnore
 */
#[AsCommand(
    name: 'theme:migrate-variables',
    description: 'Migrates template_* settings of newsletter meta to the theme_variables column (HYVOR-ish theme).'
)]
class MigrateThemeVariablesCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private ThemeService $themeService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite newsletters that already have theme variables');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Do not write anything');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $force = (bool)$input->getOption('force');
        $dryRun = (bool)$input->getOption('dry-run');
        $theme = $this->themeService->getOrDefault(ThemeService::DEFAULT_THEME);

        $migrated = 0;
        $skipped = 0;

        /** @var iterable<Newsletter> $newsletters */
        $newsletters = $this->em->getRepository(Newsletter::class)->createQueryBuilder('n')->getQuery()->toIterable();

        foreach ($newsletters as $newsletter) {
            if (!$force && $newsletter->getThemeVariables() !== []) {
                $skipped++;
                continue;
            }

            $values = $this->themeService->sanitize($theme, self::valuesFromMeta($newsletter));

            $newsletter->setTheme($theme->slug);
            $newsletter->setThemeVariables($values);
            $migrated++;

            if (!$dryRun) {
                $this->em->persist($newsletter);
            }
        }

        if (!$dryRun) {
            $this->em->flush();
        }

        $output->writeln("Migrated: $migrated, skipped: $skipped" . ($dryRun ? ' (dry run)' : ''));

        return Command::SUCCESS;
    }

    /**
     * @return array<string, string|int|float>
     */
    public static function valuesFromMeta(Newsletter $newsletter): array
    {
        $meta = $newsletter->getMeta();
        $values = [];

        $direct = [
            'color_accent' => $meta->template_color_accent,
            'color_accent_text' => $meta->template_color_accent_text,
            'color_background' => $meta->template_color_background,
            'color_background_text' => $meta->template_color_background_text,
            'color_box' => $meta->template_color_box,
            'color_box_text' => $meta->template_color_box_text,
            'font_family' => $meta->template_font_family,
            'font_weight' => $meta->template_font_weight,
            'font_weight_heading' => $meta->template_font_weight_heading,
            'box_shadow' => $meta->template_box_shadow,
        ];
        foreach ($direct as $name => $value) {
            if ($value !== null) {
                $values[$name] = $value;
            }
        }

        // numbers: "16px" -> 16, "1.6" -> 1.6
        $numbers = [
            'font_size' => $meta->template_font_size,
            'font_line_height' => $meta->template_font_line_height,
            'box_radius' => $meta->template_box_radius,
        ];
        foreach ($numbers as $name => $value) {
            if ($value !== null && is_numeric(rtrim($value, 'px'))) {
                $values[$name] = str_contains($value, '.') ? (float)$value : (int)$value;
            }
        }

        // border: "2px solid #e9ecef"
        if ($meta->template_box_border !== null && preg_match('/^(\d+)px\s+\w+\s+(\S+)$/', $meta->template_box_border, $m)) {
            $values['box_border_width'] = (int)$m[1];
            $values['box_border_color'] = $m[2];
        }

        return $values;
    }
}
