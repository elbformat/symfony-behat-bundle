<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\DependencyInjection;

use Elbformat\SymfonyBehatBundle\Logger\TestLogger;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Use TestLogger for logging.
 *
 * @author Hannes Giesenow <hannes.giesenow@elbformat.de>
 */
class TestLoggerCompilerPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasParameter('elbformat_symfony_behat.replace_logger')
            && false === $container->getParameter('elbformat_symfony_behat.replace_logger')) {
            return;
        }
        $container->setAlias('logger', TestLogger::class);
    }
}
