<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Behat\Testwork\Hook\Scope\AfterTestScope;
use Elbformat\SymfonyBehatBundle\Helper\ArrayDeepCompare;
use Elbformat\SymfonyBehatBundle\Helper\StringCompare;
use Elbformat\SymfonyBehatBundle\Logger\LogEntry;
use Elbformat\SymfonyBehatBundle\Logger\TestLogger;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface as PropertyAccessException;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyPath;
use Webmozart\Assert\Assert;

/**
 * Test interactions with the logger service.
 *
 * @author Hannes Giesenow <hannes.giesenow@elbformat.de>
 */
class LoggingContext implements Context
{
    use TableOrStringTrait;

    protected const string DEFAULT_LOG = 'main';

    #[BeforeScenario]
    public function reset(): void
    {
        TestLogger::reset();
    }

    /**
     * As we use a testHandler, logs are not available to the output.
     * So we will provide them here, if a scenario fails.
     */
    #[AfterScenario]
    public function dumpLog(AfterTestScope $event): void
    {
        if ($event->getTestResult()->isPassed()) {
            return;
        }
        echo '  '.$this->getLogsOutput();
    }

    #[Then('the log contains a(n) :level entry :text')]
    #[Then('the :log log contains a(n) :level entry :text')]
    public function theLogContainsAnEntry(string $level, string $text, string $log = self::DEFAULT_LOG, ?TableNode $table = null, bool $dumpLogs = true, ?PyStringNode $pyStringNode = null): void
    {
        $allLogs = $this->getAllEntriesByLog($log);
        $strCmp = new StringCompare();
        $mismatches = [];
        foreach (($allLogs[$level] ?? []) as $logEntry) {
            if (!$strCmp->stringEquals($logEntry->getMessage(), $text)) {
                continue;
            }
            $context = array_map($this->normalizeContextValue(...), $logEntry->getContext());
            $mismatch = null !== $table
                ? $this->getTableMismatch($table, $context)
                : $this->getPyStringMismatch($pyStringNode, $context);
            if (null === $mismatch) {
                return;
            }
            $mismatches[] = $mismatch;
        }
        $message = 'Log entry not found.';
        if ([] !== $mismatches) {
            $message .= " Entries with that message differ:\n  ".implode("\n  ", $mismatches);
        }
        if ($dumpLogs) {
            $message .= ([] !== $mismatches ? "\n" : ' ')."Did you mean one of:\n  ";
            $message .= $this->getLogsOutput($log);
        }
        throw new \DomainException($message);
    }

    #[Then('the log does not contain any :level entries')]
    #[Then('the :log log does not contain any :level entries')]
    public function theLogDoesNotContainLevelEntries(string $level, string $log = self::DEFAULT_LOG): void
    {
        $allLogs = $this->getAllEntriesByLog($log);

        if (\count($allLogs[$level] ?? []) > 0) {
            throw new \DomainException("Log entries found: \n".$this->getLogsOutput($log));
        }
    }

    /**
     * Each row is a path into the context and is compared against that one value.
     *
     * @param array<array-key, mixed> $context
     */
    protected function getTableMismatch(TableNode $table, array $context): ?string
    {
        $rows = $table->getRowsHash();
        Assert::allString($rows);
        $pa = PropertyAccess::createPropertyAccessorBuilder()->enableExceptionOnInvalidIndex()->getPropertyAccessor();
        foreach ($rows as $path => $cell) {
            try {
                $actual = $pa->getValue($context, '['.implode('][', (new PropertyPath((string) $path))->getElements()).']');
            } catch (PropertyAccessException) {
                return \sprintf('%s: missing', $path);
            }
            $mismatch = $this->getValueMismatch($this->replaceTableValues($cell), $actual);
            if (null !== $mismatch) {
                return \sprintf('%s: %s', $path, $mismatch);
            }
        }

        return null;
    }

    /**
     * Top-level keys are compared like table rows, nested arrays only need to be contained.
     *
     * @param array<array-key, mixed> $context
     */
    protected function getPyStringMismatch(?PyStringNode $pyStringNode, array $context): ?string
    {
        foreach ($this->getDataFromTableOrString(null, $pyStringNode) as $key => $expected) {
            if (!\array_key_exists($key, $context)) {
                return \sprintf('%s: missing', $key);
            }
            $mismatch = $this->getValueMismatch($expected, $context[$key]);
            if (null !== $mismatch) {
                return \sprintf('%s: %s', $key, $mismatch);
            }
        }

        return null;
    }

    protected function getValueMismatch(mixed $expected, mixed $actual): ?string
    {
        if (\is_array($actual) && (\is_array($expected) || \is_string($expected))) {
            $dc = new ArrayDeepCompare();
            if (\is_array($expected)) {
                return $dc->arrayContains($actual, $expected) ? null : $dc->getDifference();
            }
            // Deprecated. Use paths or JSON/YAML instead
            $expectedArr = json_decode($expected, true);
            if (\is_array($expectedArr)) {
                return $dc->arrayEquals($actual, $expectedArr) ? null : $dc->getDifference();
            }
        }

        $matches = \is_string($expected)
            ? (\is_scalar($actual) || $actual instanceof \Stringable) && (new StringCompare())->stringEquals((string) $actual, $expected)
            : $expected === $actual;

        return $matches ? null : \sprintf('expected %s, got %s', $this->describe($expected), $this->describe($actual));
    }

    protected function describe(mixed $value): string
    {
        return json_encode($value, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_PRESERVE_ZERO_FRACTION) ?: get_debug_type($value);
    }

    /**
     * Override to expose more object types.
     */
    protected function normalizeContextValue(mixed $value): mixed
    {
        $value = match (true) {
            $value instanceof \Throwable => [
                'class' => $value::class,
                'message' => $value->getMessage(),
                'code' => $value->getCode(),
                'previous' => $value->getPrevious(),
            ],
            $value instanceof \DateTimeInterface => $value->format(\DateTimeInterface::ATOM),
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \UnitEnum => $value->name,
            default => $value,
        };

        return \is_array($value) ? array_map($this->normalizeContextValue(...), $value) : $value;
    }

    /**
     * The default log covers all channels. Entries without a channel (logged without monolog) match every log.
     *
     * @return array<string, LogEntry[]>
     */
    protected function getAllEntriesByLog(string $log): array
    {
        $allLogs = TestLogger::getAllLogs();
        if (self::DEFAULT_LOG === $log) {
            return $allLogs;
        }

        $filtered = [];
        foreach ($allLogs as $level => $entries) {
            $entries = array_values(array_filter($entries, static fn (LogEntry $entry): bool => \in_array($entry->getChannel(), [null, $log], true)));
            if ([] !== $entries) {
                $filtered[$level] = $entries;
            }
        }

        return $filtered;
    }

    protected function getLogsOutput(string $log = self::DEFAULT_LOG): string
    {
        $output = [];
        foreach ($this->getAllEntriesByLog($log) as $level => $arr) {
            foreach ($arr as $logEntry) {
                $output[] = strtoupper($level).': '.$logEntry->getMessage().' '.json_encode($logEntry->getContext());
            }
        }

        return implode("\n  ", $output);
    }
}
