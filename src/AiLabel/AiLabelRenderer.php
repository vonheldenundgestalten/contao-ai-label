<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\AiLabel;

use Contao\StringUtil;
use Symfony\Contracts\Translation\TranslatorInterface;

class AiLabelRenderer
{
    public const CSS_CLASS = 'ai-label';

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly string $defaultStyle,
    ) {
    }

    /**
     * The media gets an aria-describedby pointing at the label, so screen readers read the
     * label as part of the image or video instead of as a second, unrelated element.
     *
     * @param string      $media  rendered <picture>, <figure>, <img> or <video>
     * @param string|null $option value of the ai_label option at the usage spot, see TagOption
     */
    public function apply(string $media, AiLabel $label, string|null $option = null, string $modifier = ''): string
    {
        if (TagOption::isDisabled($option)) {
            return $media;
        }

        $id = self::CSS_CLASS.'-'.bin2hex(random_bytes(4));

        if ($described = $this->describe($media, $id)) {
            // The label text is part of the media description now, hiding it keeps screen
            // readers from reading it a second time when they reach the label itself.
            // A hidden element that is referenced is still used for the description.
            return $this->inject($described, $this->renderLabel($label, $option, $modifier, \sprintf(' id="%s" aria-hidden="true"', $id)));
        }

        return $this->inject($media, $this->renderLabel($label, $option, $modifier));
    }

    /**
     * A label on its own, for media that is not ours to change.
     */
    public function renderStandalone(AiLabel $label, string|null $option = null, string $modifier = ''): string
    {
        if (TagOption::isDisabled($option)) {
            return '';
        }

        return $this->renderLabel($label, $option, $modifier);
    }

    /**
     * The text is for screen readers, the SVG comes from the stylesheet and the text is
     * hidden visually only.
     */
    protected function renderLabel(AiLabel $label, string|null $option, string $modifier, string $attributes = ''): string
    {
        $style = TagOption::style($option) ?? $label->style ?? $this->defaultStyle;

        $classes = [self::CSS_CLASS, self::CSS_CLASS.'-'.$label->type, self::CSS_CLASS.'-'.str_replace('_', '-', $style)];

        if ($modifier) {
            $classes[] = self::CSS_CLASS.'-'.$modifier;
        }

        return \sprintf(
            '<span class="%s"%s>%s</span>',
            implode(' ', $classes),
            $attributes,
            StringUtil::specialchars($this->translator->trans('MSC.aiLabel.'.$label->type, [], 'contao_default')),
        );
    }

    /**
     * Returns null if there is nothing to reference.
     */
    protected function describe(string $media, string $id): string|null
    {
        if (preg_match('/<video\b[^>]*>/i', $media, $match, PREG_OFFSET_CAPTURE)) {
            [$tag, $offset] = $match[0];
        } elseif (preg_match_all('/<img\b[^>]*>/i', $media, $matches, PREG_OFFSET_CAPTURE)) {
            [$tag, $offset] = end($matches[0]);
        } else {
            return null;
        }

        // Decorative media is skipped by screen readers, a description would be lost
        if (preg_match('/\salt=(["\'])\s*\1/i', $tag) || preg_match('/\saria-hidden=(["\'])true\1/i', $tag)) {
            return null;
        }

        if (preg_match('/\saria-describedby=(["\'])(.*?)\1/i', $tag, $existing)) {
            $replacement = str_replace($existing[0], \sprintf(' aria-describedby="%s %s"', $existing[2], $id), $tag);
        } else {
            $replacement = substr_replace($tag, \sprintf(' aria-describedby="%s"', $id), -1, 0);
        }

        return substr_replace($media, $replacement, $offset, \strlen($tag));
    }

    /**
     * Inside a <figure> the label goes in front of the caption, so it can be positioned
     * relative to the media.
     */
    protected function inject(string $media, string $label): string
    {
        if (false !== ($pos = stripos($media, '<figcaption'))) {
            return substr_replace($media, $label, $pos, 0);
        }

        if (false !== ($pos = strripos($media, '</figure>'))) {
            return substr_replace($media, $label, $pos, 0);
        }

        return $media.$label;
    }
}
