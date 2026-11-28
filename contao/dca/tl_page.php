<?php

declare(strict_types=1);

/*
 * trackd.one settings on the website root page ("Startpunkt einer Webseite"). Each website root of an
 * installation can measure into its own trackd.one website.
 */

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Mignuti\ContaoTrackd\EventListener\AddTrackingScriptListener;

$GLOBALS['TL_DCA']['tl_page']['fields']['trackdWebsiteId'] = [
    'exclude' => true,
    'inputType' => 'text',
    'eval' => ['maxlength' => 36, 'tl_class' => 'w50', 'decodeEntities' => true],
    'save_callback' => [
        static function ($value) {
            $value = strtolower(trim((string) $value));
            if ('' !== $value && 1 !== preg_match(AddTrackingScriptListener::WEBSITE_ID, $value)) {
                throw new \RuntimeException($GLOBALS['TL_LANG']['tl_page']['trackdWebsiteIdInvalid'] ?? 'Invalid Website ID.');
            }

            return $value;
        },
    ],
    'sql' => "varchar(36) NOT NULL default ''",
];

foreach (['trackdVitals' => false, 'trackdHeatmap' => false, 'trackdExcludeBackendUsers' => true, 'trackdExcludeMembers' => false] as $field => $default) {
    $GLOBALS['TL_DCA']['tl_page']['fields'][$field] = [
        'exclude' => true,
        'inputType' => 'checkbox',
        'eval' => ['tl_class' => 'w50 m12'],
        'sql' => ['type' => 'boolean', 'default' => $default],
    ];
}

$manipulator = PaletteManipulator::create()
    ->addLegend('trackd_legend', 'publish_legend', PaletteManipulator::POSITION_BEFORE, true)
    ->addField(
        ['trackdWebsiteId', 'trackdVitals', 'trackdHeatmap', 'trackdExcludeBackendUsers', 'trackdExcludeMembers'],
        'trackd_legend',
        PaletteManipulator::POSITION_APPEND,
    );

foreach (['root', 'rootfallback'] as $palette) {
    if (isset($GLOBALS['TL_DCA']['tl_page']['palettes'][$palette])) {
        $manipulator->applyToPalette($palette, 'tl_page');
    }
}
