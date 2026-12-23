<?php

declare(strict_types=1);

namespace Pastell\Service\Help;

use Parsedown;
use UnrecoverableException;

final class MarkdownFileRenderer
{
    // The page title is already an <h1>, so the headings of the file are shifted down one level
    private const HEADING_REPLACEMENTS = [
        '<h1>' => '<h2>',
        '</h1>' => '</h2>',
        '<h2>' => '<h3>',
        '</h2>' => '</h3>',
    ];

    public function __construct(
        private readonly Parsedown $parsedown,
    ) {
    }

    /**
     * @throws UnrecoverableException
     */
    public function render(string $file_path): string
    {
        if (!is_file($file_path) || !is_readable($file_path)) {
            throw new UnrecoverableException("Le contenu du fichier $file_path ne peut être lu");
        }
        $html = $this->parsedown->text((string)file_get_contents($file_path));
        return strtr($html, self::HEADING_REPLACEMENTS);
    }
}
