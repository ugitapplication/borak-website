<?php

namespace App\Console\Commands;

use App\Support\Publishing\ScheduledPublisher;
use Illuminate\Console\Command;

class PublishDueContent extends Command
{
    protected $signature = 'publishing:publish-due';

    protected $description = 'Publish scheduled content whose publication time has arrived';

    public function handle(ScheduledPublisher $publisher): int
    {
        $result = $publisher->run();

        $blocked = array_sum(array_column($result, 'blocked'));
        $failed = array_sum(array_column($result, 'failed'));

        $this->info(sprintf(
            'Published %d page(s), %d project(s), %d leadership record(s), %d committee(s), %d document(s) and %d governance page(s).',
            $result['pages']['published'],
            $result['projects']['published'],
            $result['people']['published'],
            $result['committees']['published'],
            $result['investor_documents']['published'],
            $result['governance_contents']['published'],
        ));

        if ($blocked > 0) {
            $this->warn(sprintf('%d scheduled record(s) were not published because their current content has not been approved. See the application log.', $blocked));
        }

        if ($failed > 0) {
            $this->error(sprintf('%d scheduled record(s) failed to publish. See the application log.', $failed));

            return self::FAILURE;
        }

        if ($blocked > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
