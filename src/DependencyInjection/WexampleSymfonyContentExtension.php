<?php

namespace Wexample\SymfonyContent\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;

class WexampleSymfonyContentExtension extends AbstractWexampleSymfonyExtension
{
    public const string PARAMETER_PUBLICATION_PREVIEW_ROLE = 'wexample_symfony_content.publication.preview_role';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $this->loadConfig(
            __DIR__,
            $container
        );

        $config = $this->processConfiguration(
            new Configuration(),
            $configs
        );

        $container->setParameter(self::PARAMETER_PUBLICATION_PREVIEW_ROLE, $config['publication']['preview_role']);
    }
}
