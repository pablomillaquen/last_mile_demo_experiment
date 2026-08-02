<?php

namespace App\Console\Commands;

use App\Experimental\Report\ComparisonReporter;
use App\Experimental\Strategies\StrategyRegistry;
use Illuminate\Console\Command;

class ExperimentalReport extends Command
{
    protected $signature = 'experimental:report
                            {--mode=geodesic : geodesic|vial}
                            {--show : imprimir agregados en consola}';

    protected $description = 'Genera y persiste el reporte comparativo de SPEC-010';

    public function handle(): int
    {
        $mode = $this->option('mode');
        $registry = new StrategyRegistry();
        $reporter = new ComparisonReporter();

        $families = [];
        foreach ($registry->all() as $name => $class) {
            $families[$name] = (new $class())->family();
        }

        $report = $reporter->build($mode, $families);
        $path = $reporter->persist($report, $mode);

        $this->info("Reporte persistido en storage/app/experimental/{$path}");

        if ($this->option('show')) {
            $this->renderTable($report);
        }

        return Command::SUCCESS;
    }

    private function renderTable(array $report): void
    {
        $headers = ['Estrategia', 'M-3 mean', 'M-7 mean', 'M-8 mean', 'M-9 mean', 'M-10 mean', 'Pasa criterio?'];
        $rows = [];
        foreach ($report['strategies'] as $name => $data) {
            $v = $report['selection_verdict'][$name] ?? [];
            $passes = isset($v['passes']) ? ($v['passes'] ? 'SÍ' : 'no') : ($v['baseline'] ?? false ? 'baseline' : '—');
            $rows[] = [
                $name,
                $data['aggregates']['M-3']['mean'],
                $data['aggregates']['M-7']['mean'],
                $data['aggregates']['M-8']['mean'],
                $data['aggregates']['M-9']['mean'],
                $data['aggregates']['M-10']['mean'],
                $passes,
            ];
        }
        $this->table($headers, $rows);
    }
}
