<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\Logger;

use Monolog\Handler\AbstractHandler;
use Monolog\Logger;
use Monolog\LogRecord;
use Webmozart\Assert\Assert;

/**
 * Passes processor data on as context key "extra".
 */
class TestLoggerHandler extends AbstractHandler
{
    public function __construct(private readonly TestLogger $logger)
    {
        // TestLogger drops debug and info anyway, so skip running processors for them.
        parent::__construct(Logger::NOTICE);
    }

    /**
     * Reads the record via array access, which works for monolog 2 arrays and monolog 3 LogRecords.
     *
     * @param array<string,mixed>|LogRecord $record
     */
    public function handle(array|LogRecord $record): bool
    {
        $levelName = $record['level_name'];
        $message = $record['message'];
        $channel = $record['channel'];
        Assert::string($levelName);
        Assert::string($message);
        Assert::string($channel);
        $level = strtolower($levelName);
        $context = (array) $record['context'];
        $extra = (array) $record['extra'];
        if ([] !== $extra) {
            $context['extra'] = $extra;
        }
        $this->logger->logToChannel($channel, $level, $message, $context);

        // Bubble to other handlers
        return false;
    }
}
