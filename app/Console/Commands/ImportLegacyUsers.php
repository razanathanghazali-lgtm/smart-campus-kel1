<?php

namespace App\Console\Commands;

use App\Services\LegacyImporter;
use Illuminate\Console\Command;

class ImportLegacyUsers extends Command
{
    protected $signature = 'campus:import-legacy {path : Path to legacy CSV file} {--report= : Write a report file}';

    protected $description = 'Import legacy users with NIM normalization and duplicate detection (FR-U5, BR-08..BR-10)';

    public function handle(LegacyImporter $importer): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $rows = $importer->readCsv($path);
        $result = $importer->import($rows);

        $this->info('Impor selesai.');
        $this->table(['Metrik', 'Jumlah'], [
            ['Baris dibaca', count($rows)],
            ['Dinormalisasi', $result['normalized']],
            ['Diimpor baru', $result['imported']],
            ['Digabung (merged)', $result['merged']],
            ['Perlu ditinjau', count($result['review'])],
        ]);

        if (! empty($result['review'])) {
            $this->warn('Kasus perlu ditinjau administrator (tidak digabung diam-diam):');
            foreach ($result['review'] as $item) {
                $this->line(' - '.json_encode($item, JSON_UNESCAPED_UNICODE));
            }
        }

        // Write report (FR-U5).
        $reportPath = (string) ($this->option('report') ?: storage_path('app/import-report.json'));
        @mkdir(dirname($reportPath), 0777, true);
        file_put_contents($reportPath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Laporan impor: {$reportPath}");

        return self::SUCCESS;
    }
}
