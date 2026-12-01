<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\Tests\DependencyInjection;

use Elbformat\SymfonyBehatBundle\DependencyInjection\Configuration;
use Elbformat\SymfonyBehatBundle\DependencyInjection\ElbformatSymfonyBehatExtension;
use Elbformat\SymfonyBehatBundle\DependencyInjection\TestLoggerCompilerPass;
use Elbformat\SymfonyBehatBundle\Logger\TestLogger;
use Elbformat\SymfonyBehatBundle\Logger\TestLoggerHandler;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(Configuration::class)]
#[CoversClass(ElbformatSymfonyBehatExtension::class)]
#[CoversClass(TestLoggerCompilerPass::class)]
class LoggerModeTest extends TestCase
{
    public function testReplacesTheLoggerByDefault(): void
    {
        $container = $this->buildContainer([]);

        $this->assertTrue($container->getParameter('elbformat_symfony_behat.replace_logger'));
        $this->assertTrue($container->hasAlias('logger'));
        $this->assertSame(TestLogger::class, (string) $container->getAlias('logger'));
    }

    public function testKeepsTheLoggerWhenNotReplacing(): void
    {
        $container = $this->buildContainer([['replace_logger' => false]]);

        $this->assertFalse($container->hasAlias('logger'));
        $this->assertTrue($container->hasDefinition(TestLoggerHandler::class));
    }

    /**
     * @param array<array<string,mixed>> $configs
     */
    private function buildContainer(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', __DIR__);
        (new ElbformatSymfonyBehatExtension())->load($configs, $container);
        (new TestLoggerCompilerPass())->process($container);

        return $container;
    }
}
