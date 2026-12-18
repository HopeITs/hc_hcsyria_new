<?php

namespace App\Console\Commands;

use App\Actions\Admin\SyncMicroStories as Sync;
use App\Exceptions\MicroUnavailable;
use Illuminate\Console\Command;

/*
 * The nightly run of the sync with the Micro (see App\Actions\Admin\SyncMicroStories). An unset or
 * unreachable Micro is not a crash: it says so and leaves every project as it was.
 */
class SyncMicroStories extends Command
{
    protected $signature = 'micro:sync-stories';

    protected $description = 'Bring the projects that came from the Micro up to date with it';

    public function handle(Sync $sync): int
    {
        try {
            $summary = $sync->handle();
        } catch (MicroUnavailable $unavailable) {
            $this->error($unavailable->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            '%d project(s) checked, %d updated (%d fact(s)); %d with a changed story, %d with changed names, %d with other coordinates; %d open for editing in the Micro; %d without a donor or category match.',
            $summary['checked'], $summary['updated'], $summary['facts'], $summary['texts'], $summary['names'], $summary['coordinates'], $summary['open'], $summary['unmatched'],
        ));

        return self::SUCCESS;
    }
}
