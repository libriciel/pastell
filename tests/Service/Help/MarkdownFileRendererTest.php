<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Help;

use Exception;
use Pastell\Service\Help\MarkdownFileRenderer;
use PastellTestCase;
use TmpFolder;
use UnrecoverableException;

final class MarkdownFileRendererTest extends PastellTestCase
{
    private TmpFolder $tmpFolder;
    private string $tmp_folder;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->tmp_folder = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->tmp_folder);
        parent::tearDown();
    }

    private function getMarkdownFileRenderer(): MarkdownFileRenderer
    {
        return $this->getObjectInstancier()->getInstance(MarkdownFileRenderer::class);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testRenderShiftsHeadings(): void
    {
        $file_path = $this->tmp_folder . '/test.md';
        file_put_contents($file_path, "# One\n\n## Two\n\n### Three\n\nText");

        self::assertSame(
            "<h2>One</h2>\n<h3>Two</h3>\n<h3>Three</h3>\n<p>Text</p>",
            $this->getMarkdownFileRenderer()->render($file_path)
        );
    }

    public function testRenderMissingFile(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le contenu du fichier /missing.md ne peut être lu');
        $this->getMarkdownFileRenderer()->render('/missing.md');
    }

    public function testRenderDirectory(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->getMarkdownFileRenderer()->render($this->tmp_folder);
    }
}
