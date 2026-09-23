<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\EventListener;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRegistry;
use VHUG\ContaoAiLabel\AiLabel\AiLabelRenderer;

/**
 * Labels <video> elements in the final page and adds the stylesheet when a label is on it.
 *
 * Videos are handled here because their src, <source src> and data-src-* are original file
 * paths, unlike the resized images, and can be matched against tl_files.
 */
#[AsEventListener]
class ResponseListener
{
    private const CSS_PATH = 'bundles/contaoailabel/ai-label.css';

    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
        private readonly AiLabelRegistry $registry,
        private readonly AiLabelRenderer $renderer,
        private readonly string $webDir,
        private readonly bool $videoEnabled,
        private readonly bool $injectCss,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $response = $event->getResponse();

        if (
            !$this->scopeMatcher->isFrontendMainRequest($event)
            || $response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || !str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html')
        ) {
            return;
        }

        $content = (string) $response->getContent();
        $original = $content;

        if ($this->videoEnabled && false !== stripos($content, '<video')) {
            $content = $this->labelVideos($content);
        }

        if ($this->injectCss) {
            $content = $this->addStylesheet($content);
        }

        if ($content !== $original) {
            $response->setContent($content);
        }
    }

    private function labelVideos(string $content): string
    {
        if (!preg_match_all('/<video\b.*?<\/video>/is', $content, $videos)) {
            return $content;
        }

        $paths = [];

        foreach ($videos[0] as $video) {
            array_push($paths, ...$this->extractPaths($video));
        }

        if (!$labels = $this->registry->findByPaths($paths)) {
            return $content;
        }

        return preg_replace_callback(
            '/<video\b.*?<\/video>(\s*<span class="'.AiLabelRenderer::CSS_CLASS.'\b)?/is',
            function (array $match) use ($labels): string {
                // Already labelled by hand
                if (!empty($match[1])) {
                    return $match[0];
                }

                preg_match('/^<video\b[^>]*\sdata-ai-label=(["\'])(.*?)\1/is', $match[0], $option);

                foreach ($this->extractPaths($match[0]) as $path) {
                    $path = $this->registry->normalizePath($path);

                    if (null !== $path && isset($labels[$path])) {
                        return $this->renderer->apply($match[0], $labels[$path], isset($option[2]) ? strtolower($option[2]) : null, 'video');
                    }
                }

                return $match[0];
            },
            $content,
        ) ?? $content;
    }

    /**
     * @return list<string>
     */
    private function extractPaths(string $video): array
    {
        preg_match_all('/\s(?:src|poster|data-src[\w-]*)=(?:"([^"]*)"|\'([^\']*)\')/i', $video, $matches);

        return array_values(array_filter(array_map(static fn (string $double, string $single): string => $double.$single, $matches[1], $matches[2])));
    }

    private function addStylesheet(string $content): string
    {
        if (
            !str_contains($content, 'class="'.AiLabelRenderer::CSS_CLASS.' ')
            || str_contains($content, self::CSS_PATH)
            || false === ($pos = stripos($content, '</head>'))
        ) {
            return $content;
        }

        $file = $this->webDir.'/'.self::CSS_PATH;
        $version = is_file($file) ? '?v='.substr(md5((string) filemtime($file)), 0, 8) : '';

        return substr_replace($content, '<link rel="stylesheet" href="'.self::CSS_PATH.$version.'">', $pos, 0);
    }
}
