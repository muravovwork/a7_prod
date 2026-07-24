<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $raw = $_ENV['CORS_ALLOW_ORIGINS'] ?? getenv('CORS_ALLOW_ORIGINS') ?: 'http://localhost:15173';
        $origins = array_values(array_filter(array_map(trim(...), explode(',', (string) $raw))));
        $container->setParameter('cors_allow_origins', $origins);
    }
}
