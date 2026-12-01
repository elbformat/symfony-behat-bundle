<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\Tests\Logger;

use Elbformat\SymfonyBehatBundle\Logger\TestLogger;
use Elbformat\SymfonyBehatBundle\Logger\TestLoggerHandler;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TestLoggerHandler::class)]
class TestLoggerHandlerTest extends TestCase
{
    protected function setUp(): void
    {
        TestLogger::reset();
    }

    public function testRecordsMessageAndContext(): void
    {
        $logger = new Logger('app', [new TestLoggerHandler(new TestLogger())]);

        $logger->warning('This is a warning', ['lorem' => 'ipsum']);

        $entries = TestLogger::getLogs('warning');
        $this->assertCount(1, $entries);
        $this->assertSame('This is a warning', $entries[0]->getMessage());
        $this->assertSame(['lorem' => 'ipsum'], $entries[0]->getContext());
    }

    public function testPassesProcessorDataOnAsContextExtra(): void
    {
        $logger = new Logger('app', [new TestLoggerHandler(new TestLogger())]);
        $logger->pushProcessor(static function (array|LogRecord $record): array|LogRecord {
            if ($record instanceof LogRecord) {
                $record->extra['request_id'] = 'abc';
            } else {
                $record['extra']['request_id'] = 'abc';
            }

            return $record;
        });

        $logger->error('This is an error', ['lorem' => 'ipsum']);

        $this->assertSame(['lorem' => 'ipsum', 'extra' => ['request_id' => 'abc']], TestLogger::getLogs('error')[0]->getContext());
    }

    public function testRecordsTheChannel(): void
    {
        $logger = new Logger('doctrine', [new TestLoggerHandler(new TestLogger())]);

        $logger->error('This is an error');

        $this->assertSame('doctrine', TestLogger::getLogs('error')[0]->getChannel());
    }

    public function testSkipsProcessorsForDebugAndInfo(): void
    {
        $calls = 0;
        $logger = new Logger('app', [new TestLoggerHandler(new TestLogger())]);
        $logger->pushProcessor(static function (array|LogRecord $record) use (&$calls): array|LogRecord {
            ++$calls;

            return $record;
        });

        $logger->debug('debug');
        $logger->info('info');
        $logger->notice('notice');

        $this->assertSame(1, $calls);
    }

    public function testLetsTheRecordBubbleToOtherHandlers(): void
    {
        $other = new TestHandler();
        $logger = new Logger('app', [new TestLoggerHandler(new TestLogger()), $other]);

        $logger->notice('This is a notice');

        $this->assertTrue($other->hasNoticeRecords());
        $this->assertCount(1, TestLogger::getLogs('notice'));
    }
}
