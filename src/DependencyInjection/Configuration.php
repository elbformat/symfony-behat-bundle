<?php

declare(strict_types=1);

namespace Elbformat\SymfonyBehatBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('elbformat_symfony_behat');
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $treeBuilder->getRootNode();
        $rootNode
            ->children()
                ->booleanNode('replace_logger')
                    ->info('Replace the "logger" service with the TestLogger. Disable to keep monolog and record through the TestLoggerHandler.')
                    ->defaultTrue()
                ->end()
        ;

        return $treeBuilder;
    }
}
