<?php

declare(strict_types=1);

namespace VHUG\ContaoAiLabel\AiLabel;

final class AiLabel
{
    public const TYPES = ['ai', 'generated', 'modified'];

    public const STYLES = ['black', 'black_transparent', 'white', 'white_transparent'];

    public function __construct(
        public readonly string $type,
        public readonly string|null $style = null,
    ) {
    }

    public static function fromRow(string|null $type, string|null $style): self|null
    {
        if (!\in_array($type, self::TYPES, true)) {
            return null;
        }

        return new self($type, \in_array($style, self::STYLES, true) ? $style : null);
    }
}
