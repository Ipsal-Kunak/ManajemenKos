<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Command;

class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'kos:generate-invoices {period? : Periode YYYY-MM}';

    protected $description = 'Membuat tagihan bulanan untuk semua penghuni aktif';

    public function handle(InvoiceService $invoiceService): int
    {
        $period = $this->argument('period') ?: now()->format('Y-m');
        $count = $invoiceService->generate($period);
        $this->info("{$count} tagihan diproses untuk {$period}.");

        return self::SUCCESS;
    }
}
