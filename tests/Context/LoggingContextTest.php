<?php

declare(strict_types=1);

namespace Context;

use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Testwork\Hook\Scope\AfterTestScope;
use Behat\Testwork\Tester\Result\TestResult;
use Elbformat\SymfonyBehatBundle\Context\LoggingContext;
use Elbformat\SymfonyBehatBundle\Logger\TestLogger;
use Elbformat\SymfonyBehatBundle\Tests\fixtures\Enum\MyBackedEnum;
use Elbformat\SymfonyBehatBundle\Tests\fixtures\Enum\MyEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LoggingContext::class)]
class LoggingContextTest extends TestCase
{
    protected ?LoggingContext $loggingContext = null;

    protected function setUp(): void
    {
        $this->loggingContext = new LoggingContext();
        $this->loggingContext->reset();
    }

    public function testTheLogContainsAnEntry(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $this->loggingContext->theLogContainsAnEntry('warn', 'This is a warning');
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryRegex(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $this->loggingContext->theLogContainsAnEntry('warn', '~This is a.*');
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryContext(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning', ['lorem' => 'ipsum']);
        $this->loggingContext->theLogContainsAnEntry('warn', 'This is a warning', table: new TableNode([
            [
                'lorem',
                'ipsum',
            ],
        ]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryContextRegex(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning', ['lorem' => 'ipsum']);
        $this->loggingContext->theLogContainsAnEntry('warn', 'This is a warning', table: new TableNode([
            [
                'lorem',
                '~ips.*',
            ],
        ]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('provideTableArray')]
    public function testTheLogContainsAnEntryContextArray(string $key, string $val): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning', ['lorem' => ['dolor' => 'sit']]);
        $this->loggingContext->theLogContainsAnEntry('warn', 'This is a warning', table: new TableNode([[$key, $val]]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    public static function provideTableArray(): iterable
    {
        yield ['lorem.dolor', 'sit'];
        yield ['[lorem][dolor]', 'sit'];
        // @deprecated
        yield ['lorem', '{"dolor":"sit"}'];
    }

    public function testTheLogContainsAnEntryFiltersByChannel(): void
    {
        $logger = new TestLogger();
        $logger->logToChannel('doctrine', 'error', 'This is an error');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', 'doctrine', dumpLogs: false);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', dumpLogs: false);
        $this->expectException(\DomainException::class);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', 'security', dumpLogs: false);
    }

    public function testTheLogContainsAnEntryWithoutChannelMatchesEveryLog(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', 'security', dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryFailNoEntry(): void
    {
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->loggingContext->theLogContainsAnEntry('warn', 'This is a warning');
    }

    public function testTheLogContainsAnEntryFailWrongSeverity(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is a warning');
    }

    public function testTheLogContainsAnEntryFailWrongMessage(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is a warning');
    }

    public function testTheLogContainsAnEntryFailMissingContext(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->expectExceptionMessage('ERROR: This is an error');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'ipsum']]));
    }

    public function testTheLogContainsAnEntryFailWrongContextValue(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => 'dolor']);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->expectExceptionMessage('ERROR: This is an error');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'ipsum']]));
    }

    public function testTheLogContainsAnEntryFailWrongContextArray(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => ['dolor' => 'sit']]);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->expectExceptionMessage('ERROR: This is an error');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', '{"ipsum": "sit"}']]));
    }

    public function testTheLogContainsAnEntryFailNoJsonCell(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => ['dolor' => 'sit']]);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('lorem: expected "sit", got {"dolor":"sit"}');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'sit']]), dumpLogs: false);
    }

    public function testTheLogContainsAnEntryChecksEveryRow(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => 'ipsum', 'dolor' => 'sit']);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entry not found.');
        $this->expectExceptionMessage('dolor: expected "amet", got "sit"');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'ipsum'], ['dolor', 'amet']]));
    }

    public function testTheLogContainsAnEntryReadsTheLoggedException(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['exception' => new \RuntimeException('Not found: 42', 404, new \LogicException('inner'))]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([
            ['exception.class', 'RuntimeException'],
            ['exception.message', '~Not found: \d+'],
            ['exception.code', '404'],
            ['exception.previous.class', 'LogicException'],
            ['exception.previous.message', 'inner'],
            ['exception.previous.previous', 'NULL'],
        ]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function provideTypedValues(): iterable
    {
        yield 'null' => [null, 'NULL'];
        yield 'true' => [true, 'TRUE'];
        yield 'false' => [false, 'FALSE'];
        yield 'int' => [1, '(int) 1'];
        yield 'float' => [1.5, '(float) 1.5'];
    }

    #[DataProvider('provideTypedValues')]
    public function testTheLogContainsAnEntryComparesTypedValues(mixed $actual, string $expected): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => $actual]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', $expected]]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryFailNullForMissingKey(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', []);
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('lorem: missing');
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'NULL']]), dumpLogs: false);
    }

    public function testTheLogContainsAnEntryPyString(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => ['dolor' => 'sit', 'amet' => 1]]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', dumpLogs: false, pyStringNode: new PyStringNode(['{"lorem": {"dolor": "sit"}}'], 1));
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryChecksLaterEntriesWithTheSameMessage(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['lorem' => ['a' => 1]]);
        $logger->log('error', 'This is an error', ['lorem' => 'ipsum']);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['lorem', 'ipsum']]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function providePyStringScalars(): iterable
    {
        yield 'string cast' => ['{"id": "42"}'];
        yield 'regex' => ['{"id": "~4\\\\d"}'];
        yield 'typed' => ['{"id": 42}'];
    }

    #[DataProvider('providePyStringScalars')]
    public function testTheLogContainsAnEntryPyStringComparesTopLevelScalarsLikeTables(string $json): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['id' => 42]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', dumpLogs: false, pyStringNode: new PyStringNode([$json], 1));
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogContainsAnEntryTablePathAddressesASingleListEntry(): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['items' => [['name' => 'foo', 'id' => 1], ['name' => 'bar']]]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['items.1.name', 'bar']]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function provideObjects(): iterable
    {
        yield 'date' => [new \DateTimeImmutable('2020-01-02 03:04:05+01:00'), '2020-01-02T03:04:05+01:00'];
        yield 'backed enum' => [MyBackedEnum::case2, 'case2'];
        yield 'unit enum' => [MyEnum::case1, 'case1'];
    }

    #[DataProvider('provideObjects')]
    public function testTheLogContainsAnEntryMatchesObjects(mixed $actual, string $expected): void
    {
        $logger = new TestLogger();
        $logger->log('error', 'This is an error', ['value' => $actual]);
        $this->loggingContext->theLogContainsAnEntry('error', 'This is an error', table: new TableNode([['value', $expected]]), dumpLogs: false);
        $this->expectNotToPerformAssertions();
    }

    // theLogDoesNotContainLevelEntries()

    public function testTheLogDoesNotContainLevelEntries(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $this->loggingContext->theLogDoesNotContainLevelEntries('error');
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogDoesNotContainLevelEntriesOfOtherChannel(): void
    {
        $logger = new TestLogger();
        $logger->logToChannel('doctrine', 'error', 'This is an error');
        $this->loggingContext->theLogDoesNotContainLevelEntries('error', 'security');
        $this->expectNotToPerformAssertions();
    }

    public function testTheLogDoesNotContainLevelEntriesFail(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Log entries found');
        $this->expectExceptionMessage('This is a warning');
        $this->loggingContext->theLogDoesNotContainLevelEntries('warn');
    }

    // dumpLog
    public function testDumpLogPassed(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $result = $this->createMock(TestResult::class);
        $result->method('isPassed')->willReturn(true);
        $event = $this->createMock(AfterTestScope::class);
        $event->method('getTestResult')->willReturn($result);
        ob_start();
        $this->loggingContext->dumpLog($event);
        $text = ob_get_clean();
        $this->assertEmpty($text);
    }

    public function testDumpLogNotPassed(): void
    {
        $logger = new TestLogger();
        $logger->log('warn', 'This is a warning');
        $result = $this->createMock(TestResult::class);
        $result->method('isPassed')->willReturn(false);
        $event = $this->createMock(AfterTestScope::class);
        $event->method('getTestResult')->willReturn($result);
        ob_start();
        $this->loggingContext->dumpLog($event);
        $text = ob_get_clean();
        $this->assertStringContainsString('This is a warning', $text);
    }
}
