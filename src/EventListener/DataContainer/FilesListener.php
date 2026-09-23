<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\EventListener\DataContainer;

use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Input;

#[AsCallback(table: 'tl_files', target: 'config.onload')]
class FilesListener
{
    private const VIDEO_EXTENSIONS = ['mp4', 'm4v', 'mov', 'webm', 'ogv'];

    /**
     * @param list<string> $imageExtensions
     */
    public function __construct(private readonly array $imageExtensions)
    {
    }

    public function __invoke(DataContainer|null $dc = null): void
    {
        if (null === $dc) {
            return;
        }

        $extension = strtolower(pathinfo((string) $dc->id, PATHINFO_EXTENSION));

        if (
            'editAll' !== Input::get('act')
            && !\in_array($extension, [...$this->imageExtensions, ...self::VIDEO_EXTENSIONS], true)
        ) {
            return;
        }

        PaletteManipulator::create()
            ->addLegend('ai_label_legend', null, PaletteManipulator::POSITION_APPEND)
            ->addField(['aiLabel', 'aiLabelStyle'], 'ai_label_legend', PaletteManipulator::POSITION_APPEND)
            ->applyToPalette('default', 'tl_files')
        ;
    }
}
