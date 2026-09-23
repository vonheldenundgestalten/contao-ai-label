<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\AiLabel;

/**
 * The per-usage option "ai_label": off, 0, false, none or one of AiLabel::STYLES.
 */
final class TagOption
{
    private const PARAMETER = 'ai_label';

    /**
     * The parameter has to go, the core figure tag would pass it on to the FigureBuilder
     * and fail.
     *
     * @return array{0: string, 1: string|null} the cleaned parameter and the option value
     */
    public static function extract(string $parameter): array
    {
        if (!str_contains($parameter, self::PARAMETER)) {
            return [$parameter, null];
        }

        // The core restores = and & the same way before parsing
        [$base, $query] = array_pad(explode('?', str_replace(['&#61;', '&amp;'], ['=', '&'], $parameter), 2), 2, null);

        if (null === $query) {
            return [$parameter, null];
        }

        $option = null;
        $parts = [];

        foreach (explode('&', $query) as $part) {
            if (preg_match('/^'.self::PARAMETER.'=(.*)$/', $part, $matches)) {
                $option = strtolower(urldecode($matches[1]));
                continue;
            }

            $parts[] = $part;
        }

        return [$parts ? $base.'?'.implode('&', $parts) : $base, $option];
    }

    public static function isDisabled(string|null $option): bool
    {
        return \in_array($option, ['off', '0', 'false', 'none'], true);
    }

    public static function style(string|null $option): string|null
    {
        return \in_array($option, AiLabel::STYLES, true) ? $option : null;
    }
}
