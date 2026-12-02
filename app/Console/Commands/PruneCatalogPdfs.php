<?php

namespace App\Console\Commands;

use App\Services\CatalogPdfService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogs:prune {--dry-run : List orphan PDFs without deleting them}')]
#[Description('Delete catalog PDFs in storage that no product references')]
class PruneCatalogPdfs extends Command
{
    public function handle(CatalogPdfService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $orphans = $service->pruneOrphans($dryRun);

        if ($orphans === []) {
            $this->info('No orphan catalog PDFs found.');

            return self::SUCCESS;
        }

        $this->info(($dryRun ? 'Would delete ' : 'Deleted ').count($orphans).' orphan catalog PDF(s).');

        if ($this->getOutput()->isVerbose()) {
            foreach ($orphans as $path) {
                $this->line($path);
            }
        }

        return self::SUCCESS;
    }
}
