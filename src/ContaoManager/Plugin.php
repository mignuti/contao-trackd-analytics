<?php

declare(strict_types=1);

namespace Mignuti\ContaoTrackd\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Mignuti\ContaoTrackd\ContaoTrackdBundle;

final class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(ContaoTrackdBundle::class)->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }
}
