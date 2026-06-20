<?php

namespace App\Console\Commands;

use App\Enums\PlatformInvoiceStatus;
use App\Models\PlatformInvoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupDuplicateSubscriptionInvoices extends Command
{
    protected $signature = 'subscription:cleanup-duplicate-invoices {--dry-run : List duplicates without voiding}';

    protected $description = 'Void duplicate pending platform invoices left over from plan activation';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $orphanIds = PlatformInvoice::query()
            ->where('status', PlatformInvoiceStatus::Pending)
            ->whereNotNull('subscription_id')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('platform_invoices as paid')
                    ->whereColumn('paid.subscription_id', 'platform_invoices.subscription_id')
                    ->where('paid.status', PlatformInvoiceStatus::Paid->value)
                    ->whereColumn('paid.id', '!=', 'platform_invoices.id');
            })
            ->pluck('id');

        $staleUpgradeIds = PlatformInvoice::query()
            ->where('status', PlatformInvoiceStatus::Pending)
            ->whereNull('subscription_id')
            ->whereNotNull('meta->requested_plan_id')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('platform_invoices as paid')
                    ->whereColumn('paid.school_id', 'platform_invoices.school_id')
                    ->where('paid.status', PlatformInvoiceStatus::Paid->value)
                    ->whereNotNull('paid.subscription_id');
            })
            ->pluck('id');

        $ids = $orphanIds->merge($staleUpgradeIds)->unique();

        if ($ids->isEmpty()) {
            $this->info('No duplicate pending invoices found.');

            return self::SUCCESS;
        }

        $this->info('Found '.$ids->count().' duplicate pending invoice(s).');

        if ($dryRun) {
            PlatformInvoice::query()->whereIn('id', $ids)->get()->each(function (PlatformInvoice $invoice) {
                $this->line("- {$invoice->invoice_number} ({$invoice->status->value}) school={$invoice->school_id}");
            });

            return self::SUCCESS;
        }

        PlatformInvoice::query()
            ->whereIn('id', $ids)
            ->update(['status' => PlatformInvoiceStatus::Void]);

        $this->info('Voided '.$ids->count().' duplicate pending invoice(s).');

        return self::SUCCESS;
    }
}
