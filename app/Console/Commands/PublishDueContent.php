<?php

namespace App\Console\Commands;

use App\Support\Publishing\ScheduledPublisher;
use Illuminate\Console\Command;

class PublishDueContent extends Command
{
    protected $signature = 'publishing:publish-due';

    protected $description = 'Publish scheduled pages and projects whose publication time has arrived';

    public function handle(ScheduledPublisher $publisher): int
    {
        $result = $publisher->run();

        $this->info(sprintf(
            'Published %d page(s) and %d project(s).',
            $result['pages']['published'],
            $result['projects']['published'],
        ));

        $failed = $result['pages']['failed'] + $result['projects']['failed'];

        if ($failed > 0) {
            $this->error(sprintf('%d scheduled record(s) failed to publish. See the application log.', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
