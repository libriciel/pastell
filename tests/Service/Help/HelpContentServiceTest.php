<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Help;

use Exception;
use Pastell\Service\Help\HelpContentService;
use Pastell\Service\Help\MarkdownFileRenderer;
use PastellTestCase;
use TmpFolder;

final class HelpContentServiceTest extends PastellTestCase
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

    private function getHelpContentService(string $rgpd_page_path = ''): HelpContentService
    {
        return new HelpContentService(
            $this->getObjectInstancier()->getInstance(MarkdownFileRenderer::class),
            $this->tmp_folder,
            $rgpd_page_path,
        );
    }

    public function testRgpdContent(): void
    {
        $rgpd_page_path = $this->tmp_folder . '/RGPD.md';
        file_put_contents($rgpd_page_path, '# DPO');
        self::assertSame('<h2>DPO</h2>', $this->getHelpContentService($rgpd_page_path)->getRgpdContent());
    }

    public function testMissingRgpdContent(): void
    {
        self::assertSame(
            "<div class='alert alert-danger'>Le contenu du fichier /&lt;b&gt;.md ne peut être lu</div>",
            $this->getHelpContentService('/<b>.md')->getRgpdContent()
        );
    }

    public function testPastellChangelog(): void
    {
        file_put_contents($this->tmp_folder . '/CHANGELOG.md', '# Changelog');
        self::assertSame('<h2>Changelog</h2>', $this->getHelpContentService()->getPastellChangelog());
    }

    public function testExtensionChangelog(): void
    {
        file_put_contents($this->tmp_folder . '/CHANGELOG.md', '## 1.0.0');
        self::assertSame(
            '<h3>1.0.0</h3>',
            $this->getHelpContentService()->getExtensionChangelog($this->tmp_folder)
        );
    }

    public function testMissingExtensionChangelog(): void
    {
        self::assertSame(
            "Le CHANGELOG n'est pas disponible pour cette extension",
            $this->getHelpContentService()->getExtensionChangelog($this->tmp_folder)
        );
    }
}
