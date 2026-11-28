<?php

declare(strict_types=1);

namespace Mignuti\ContaoTrackd;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * trackd.one for Contao 5.3 / 5.7 / 6.0.
 *
 * Settings live on the website root page (tl_page, see contao/dca); the script tag is added to every front end
 * page by EventListener\AddTrackingScriptListener. getPath() of AbstractBundle is the package root, so Contao
 * finds contao/ (DCA, languages).
 */
final class ContaoTrackdBundle extends AbstractBundle
{
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.yaml');
    }
}
