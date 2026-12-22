<?php

namespace Wexample\SymfonyContent\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_content');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('publication')
                    ->addDefaultsIfNotSet()
                    ->children()
                        // Who reads a draft or what is scheduled, before the
                        // public does; null, nobody.
                        ->scalarNode('preview_role')
                            ->defaultValue('ROLE_ADMIN')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
