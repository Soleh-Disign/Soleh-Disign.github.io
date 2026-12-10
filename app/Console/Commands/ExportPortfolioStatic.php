<?php

namespace App\Console\Commands;

use App\Services\PortfolioSnapshotService;
use App\Services\StaticSiteExporter;
use Illuminate\Console\Command;

class ExportPortfolioStatic extends Command
{
    protected $signature = 'portfolio:export {--output=docs : Output directory relative to project root}';

    protected $description = 'Export the Laravel portfolio and uploaded project proof photos to a static site for GitHub Pages';

    public function handle(StaticSiteExporter $exporter, PortfolioSnapshotService $snapshotService): int
    {
        $snapshotService->exportJson();
        $outputDir = (string) $this->option('output');

        $result = $exporter->export($outputDir);

        $this->info("Static portfolio exported to: {$result['output_path']}");
        $this->line("Projects included: {$result['projects_count']}");

        return self::SUCCESS;
    }
}
