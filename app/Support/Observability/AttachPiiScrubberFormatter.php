<?php

namespace App\Support\Observability;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class AttachPiiScrubberFormatter implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        $context = $record->context;
        if (! empty($context)) {
            $context = PiiAttributeScrubber::scrub($context);
        }

        $extra = $record->extra;
        if (! empty($extra)) {
            $extra = PiiAttributeScrubber::scrub($extra);
        }

        return $record->with(context: $context, extra: $extra);
    }
}
