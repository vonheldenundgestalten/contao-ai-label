<?php

declare(strict_types=1);

use VHUG\ContaoAiLabel\AiLabel\AiLabel;

// The fields are added to the palette in FilesListener (images and videos only)

$GLOBALS['TL_DCA']['tl_files']['fields']['aiLabel'] = [
    'exclude' => true,
    'inputType' => 'select',
    'options' => AiLabel::TYPES,
    'reference' => &$GLOBALS['TL_LANG']['tl_files']['aiLabelTypes'],
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 16, 'default' => ''],
];

$GLOBALS['TL_DCA']['tl_files']['fields']['aiLabelStyle'] = [
    'exclude' => true,
    'inputType' => 'select',
    'options' => AiLabel::STYLES,
    'reference' => &$GLOBALS['TL_LANG']['tl_files']['aiLabelStyles'],
    'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 32, 'default' => ''],
];
