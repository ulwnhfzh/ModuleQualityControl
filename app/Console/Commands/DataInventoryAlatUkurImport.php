<?php

namespace App\Console\Commands;

use App\Services\DataInventoryAlatUkur\InventoryImporter;
use Illuminate\Console\Command;

class DataInventoryAlatUkurImport extends Command
{
    protected $signature = 'data-inventory-alat-ukur:import
        {file : Path file Excel}
        {--fresh : Ganti baris impor sebelumnya; input manual tetap dipertahankan}';

    protected $description = 'Impor data Excel DATA INVENTORY ALAT UKUR ke database';

    public function handle(InventoryImporter $importer): int
    {
        $path = (string) $this->argument('file');

        if (!is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        $this->info('Memulai impor...');
        $result = $importer->import($path, (bool) $this->option('fresh'));

        $this->newLine();
        $this->line('Jumlah data yang masuk:');
        foreach ($result['counts'] as $table => $total) {
            $this->line(sprintf('  %-24s %8d baris', $table, $total));
        }

        if (!empty($result['warnings'])) {
            $this->newLine();
            $this->warn('Catatan dari impor (' . count($result['warnings']) . '):');
            foreach ($result['warnings'] as $warning) {
                $this->warn('  - ' . $warning);
            }
        }

        $this->newLine();
        $this->info('Impor selesai.');
        return self::SUCCESS;
    }
}
