<?php

declare(strict_types=1);

namespace Pastell\Service\Help;

use UnrecoverableException;

final class HelpContentService
{
    private const CHANGELOG_FILENAME = 'CHANGELOG.md';

    public function __construct(
        private readonly MarkdownFileRenderer $markdownFileRenderer,
        private readonly string $pastell_path,
        private readonly string $rgpd_page_path,
    ) {
    }

    public function getRgpdContent(): string
    {
        return $this->renderOrAlert($this->rgpd_page_path);
    }

    public function getPastellChangelog(): string
    {
        return $this->renderOrAlert($this->getChangelogPath($this->pastell_path));
    }

    public function getExtensionChangelog(string $extension_path): string
    {
        try {
            return $this->markdownFileRenderer->render($this->getChangelogPath($extension_path));
        } catch (UnrecoverableException) {
            return "Le CHANGELOG n'est pas disponible pour cette extension";
        }
    }

    private function getChangelogPath(string $directory): string
    {
        return $directory . '/' . self::CHANGELOG_FILENAME;
    }

    private function renderOrAlert(string $file_path): string
    {
        try {
            return $this->markdownFileRenderer->render($file_path);
        } catch (UnrecoverableException $e) {
            $message = htmlspecialchars($e->getMessage());
            return "<div class='alert alert-danger'>$message</div>";
        }
    }
}
