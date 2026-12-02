<?php

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->parameters()->set('pilota.default_uri', 'http://127.0.0.1:8089');
    $path = dirname(__DIR__, 2).'/var/private/'.($container->env() === 'test' ? 'test-database-url' : 'database-url');
    $container->parameters()->set('pilota.database_url', is_file($path) ? trim(file_get_contents($path)) : null);
    $secretPath = dirname(__DIR__, 2).'/var/private/app-secret';
    $container->parameters()->set('pilota.app_secret', is_file($secretPath) ? trim(file_get_contents($secretPath)) : null);
};
