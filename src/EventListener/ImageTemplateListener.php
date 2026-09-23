<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Image\Studio\Figure;
use Contao\Template;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRegistry;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRenderer;
use VHUG\ContaoAiLabel\AiLabel\TagOption;

/**
 * Labels the image templates rendered via $this->insert('image', ...).
 */
#[AsHook('parseFrontendTemplate')]
class ImageTemplateListener
{
    public function __construct(
        private readonly AiLabelRegistry $registry,
        private readonly AiLabelRenderer $renderer,
        private readonly bool $imageTemplateEnabled,
    ) {
    }

    public function __invoke(string $buffer, string $templateName, Template|null $template = null): string
    {
        if (
            !$this->imageTemplateEnabled
            || null === $template
            || !str_starts_with($templateName, 'image')
            || str_contains($buffer, AiLabelRenderer::CSS_CLASS)
        ) {
            return $buffer;
        }

        $option = null !== $template->ai_label ? strtolower((string) $template->ai_label) : null;

        if (TagOption::isDisabled($option)) {
            return $buffer;
        }

        $file = $template->figure instanceof Figure
            ? $template->figure->getImage()->getFilePath()
            : ($template->singleSRC ?: $template->uuid);

        if (!$aiLabel = $this->registry->find($file)) {
            return $buffer;
        }

        return $this->renderer->apply($buffer, $aiLabel, $option);
    }
}
