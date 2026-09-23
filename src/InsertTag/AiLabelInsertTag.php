<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\InsertTag;

use Contao\CoreBundle\DependencyInjection\Attribute\AsInsertTag;
use Contao\CoreBundle\InsertTag\InsertTagResult;
use Contao\CoreBundle\InsertTag\OutputType;
use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\Resolver\InsertTagResolverNestedResolvedInterface;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRegistry;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRenderer;
use VHUG\ContaoAiLabel\AiLabel\TagOption;

/**
 * {{ai_label::<uuid|path>}} for media the automatic labelling does not reach.
 */
#[AsInsertTag('ai_label')]
class AiLabelInsertTag implements InsertTagResolverNestedResolvedInterface
{
    public function __construct(
        private readonly AiLabelRegistry $registry,
        private readonly AiLabelRenderer $renderer,
    ) {
    }

    public function __invoke(ResolvedInsertTag $insertTag): InsertTagResult
    {
        [$parameter, $option] = TagOption::extract((string) $insertTag->getParameters()->get(0));
        $aiLabel = $this->registry->find(explode('?', $parameter, 2)[0]);

        return new InsertTagResult($aiLabel ? $this->renderer->renderStandalone($aiLabel, $option) : '', OutputType::html);
    }
}
