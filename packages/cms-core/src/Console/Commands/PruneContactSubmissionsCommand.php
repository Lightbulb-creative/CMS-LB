<?php

declare(strict_types=1);

namespace Cms\Core\Console\Commands;

use Cms\Core\Models\ContactSubmission;
use Illuminate\Console\Command;

class PruneContactSubmissionsCommand extends Command
{
    protected $signature = 'cms:rodo:prune-submissions';

    protected $description = 'Trwale usuwa zgłoszenia z formularzy kontaktowych, których okres retencji RODO wygasł.';

    public function handle(): int
    {
        $deleted = ContactSubmission::query()
            ->whereNotNull('retain_until')
            ->where('retain_until', '<=', now())
            ->delete();

        $this->info("Usunięto przeterminowanych zgłoszeń RODO: {$deleted}");

        return self::SUCCESS;
    }
}
