<?php

declare(strict_types=1);

namespace AstroMasters\DynamicForm;

use AstroMasters\DynamicForm\Contract\DynamicFormBuilderInterface;
use AstroMasters\DynamicForm\Registry\DynamicFormRegistry;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

final class AstroMastersDynamicFormBundle extends AbstractBundle
{
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->extension('doctrine_migrations', [
            'migrations_paths' => [
                'AstroMasters\\DynamicForm\\Migrations' => dirname(__DIR__).'/migrations',
            ],
        ]);
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(DynamicFormBuilderInterface::class)
            ->addTag('astromasters.dynamic_form_builder');

        $configurator->services()
            ->set(DynamicFormRegistry::class)
            ->arg('$builders', tagged_iterator('astromasters.dynamic_form_builder'));
    }
}
