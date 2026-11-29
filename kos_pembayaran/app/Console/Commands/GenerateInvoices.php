<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:generate {period? : The period in YYYY-MM format}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate monthly invoices for active tenancies';

    /**
     * Execute the console command.
     */
    public function handle(InvoiceService $invoiceService): int
    {
        $period = $this->argument('period') ?: Carbon::now()->format('Y-m');

        $this->info("Generating invoices for period: {$period}...");
        $count = $invoiceService->generateInvoicesForPeriod($period);
        $invoiceService->updatePenalties();

        $this->info("Successfully generated {$count} new invoice(s).");

        return self::SUCCESS;
    }
}
