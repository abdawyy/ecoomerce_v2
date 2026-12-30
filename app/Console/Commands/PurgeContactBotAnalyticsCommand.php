<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class PurgeContactBotAnalyticsCommand extends Command
{
    protected $signature = 'analytics:purge-contact-bots {date?}';

    protected $description = 'Delete contact-only analytics sessions for a day';

    public function handle(): int
    {
        if (! Schema::hasTable('page_views')) {
            $this->info('page_views table is missing.');

            return self::SUCCESS;
        }

        $date = $this->argument('date')
            ? Carbon::parse($this->argument('date'))
            : Carbon::today();
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $sessionIds = PageView::query()
            ->whereBetween('viewed_at', [$start, $end])
            ->select('session_id')
            ->groupBy('session_id')
            ->havingRaw("SUM(CASE WHEN page_key = 'contact' THEN 1 ELSE 0 END) > 0")
            ->havingRaw("SUM(CASE WHEN page_key <> 'contact' THEN 1 ELSE 0 END) = 0")
            ->pluck('session_id');

        if ($sessionIds->isEmpty()) {
            $this->info('No contact-only sessions to remove.');

            return self::SUCCESS;
        }

        $deleted = PageView::query()
            ->whereBetween('viewed_at', [$start, $end])
            ->where('page_key', 'contact')
            ->whereIn('session_id', $sessionIds)
            ->delete();

        $this->info('Removed '.$deleted.' contact-only page views.');

        return self::SUCCESS;
    }
}
