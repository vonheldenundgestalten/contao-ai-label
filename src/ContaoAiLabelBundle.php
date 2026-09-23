<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use VHUG\ContaoAiLabel\AiLabel\AiLabel;

class ContaoAiLabelBundle extends AbstractBundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->enumNode('default_style')
                    ->values(AiLabel::STYLES)
                    ->defaultValue('white_transparent')
                ->end()
                ->booleanNode('inject_css')
                    ->defaultTrue()
                ->end()
                ->arrayNode('auto')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('insert_tags')->defaultTrue()->end()
                        ->booleanNode('image_template')->defaultTrue()->end()
                        ->booleanNode('video')->defaultTrue()->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('contao_ai_label.default_style', $config['default_style'])
            ->set('contao_ai_label.inject_css', $config['inject_css'])
            ->set('contao_ai_label.auto.insert_tags', $config['auto']['insert_tags'])
            ->set('contao_ai_label.auto.image_template', $config['auto']['image_template'])
            ->set('contao_ai_label.auto.video', $config['auto']['video'])
        ;

        $container->import('../config/services.yaml');
    }
}
