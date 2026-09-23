<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\InsertTag;

use Contao\CoreBundle\DependencyInjection\Attribute\AsInsertTag;
use Contao\CoreBundle\InsertTag\InsertTagResult;
use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\ResolvedParameters;
use Contao\CoreBundle\InsertTag\Resolver\InsertTagResolverNestedResolvedInterface;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRegistry;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRenderer;
use VHUG\ContaoAiLabel\AiLabel\TagOption;

/**
 * Takes the tags over from the core resolver, the higher priority wins.
 */
#[AsInsertTag('picture', priority: 100)]
#[AsInsertTag('figure', priority: 100)]
#[AsInsertTag('image', priority: 100)]
class MediaInsertTag implements InsertTagResolverNestedResolvedInterface
{
    public function __construct(
        private readonly InsertTagResolverNestedResolvedInterface $inner,
        private readonly AiLabelRegistry $registry,
        private readonly AiLabelRenderer $renderer,
        private readonly bool $insertTagsEnabled,
    ) {
    }

    public function __invoke(ResolvedInsertTag $insertTag): InsertTagResult
    {
        $parameters = $insertTag->getParameters()->all();
        [$parameters[0], $option] = TagOption::extract((string) ($parameters[0] ?? ''));

        $result = ($this->inner)(new ResolvedInsertTag($insertTag->getName(), new ResolvedParameters($parameters), $insertTag->getFlags()));

        if (!$this->insertTagsEnabled || TagOption::isDisabled($option) || '' === $result->getValue()) {
            return $result;
        }

        $file = explode('?', $parameters[0], 2)[0];

        if (!$aiLabel = $this->registry->find($file)) {
            return $result;
        }

        return $result->withValue($this->renderer->apply($result->getValue(), $aiLabel, $option));
    }
}
