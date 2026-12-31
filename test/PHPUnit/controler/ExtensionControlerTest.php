<?php

declare(strict_types=1);

class ExtensionControlerTest extends ControlerTestCase
{
    private TmpFolder $tmpFolder;
    private string $extension_path;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpFolder = new TmpFolder();
        $this->extension_path = $this->tmpFolder->create();
    }

    protected function tearDown(): void
    {
        $this->tmpFolder->delete($this->extension_path);
        parent::tearDown();
    }

    /**
     * @throws Exception
     */
    private function displayChangelog(): void
    {
        $extensionLoader = $this->getObjectInstancier()->getInstance(ExtensionLoader::class);
        $extension_ids = $extensionLoader->loadExtension([$this->extension_path]);

        $extensionControler = $this->getControlerInstance(ExtensionControler::class);
        $this->setGetInfo(['id_extension' => $extension_ids[$this->extension_path]]);
        $extensionControler->changelogAction();
    }

    /**
     * @throws Exception
     */
    public function testChangelog(): void
    {
        file_put_contents($this->extension_path . '/CHANGELOG.md', '## 1.0.0');
        $this->expectOutputRegex('#<h3>1\.0\.0</h3>#');
        $this->displayChangelog();
    }

    /**
     * @throws Exception
     */
    public function testMissingChangelog(): void
    {
        $this->expectOutputRegex("#Le CHANGELOG n'est pas disponible pour cette extension#");
        $this->displayChangelog();
    }

    /**
     * @throws Exception
     */
    public function testIndex(): void
    {
        $this->expectOutputRegex('#pastell_cdg59#');
        $this->getControlerInstance(ExtensionControler::class)->indexAction();
    }

    /**
     * @throws Exception
     */
    public function testDetail(): void
    {
        $extension_path = __DIR__ . '/../fixtures/extensions/extension-test';
        $extension_ids = $this->getObjectInstancier()
            ->getInstance(ExtensionLoader::class)
            ->loadExtension([$extension_path]);
        $this->setGetInfo(['id_extension' => $extension_ids[$extension_path]]);
        $this->expectOutputRegex('#Extension « Glaneur »#');
        $this->getControlerInstance(ExtensionControler::class)->detailAction();
    }

    /**
     * @throws Exception
     */
    public function testDetailNotFound(): void
    {
        $this->setGetInfo(['id_extension' => 42]);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("L'extension #42 n'existe pas.");
        $this->getControlerInstance(ExtensionControler::class)->detailAction();
    }

    /**
     * @throws Exception
     */
    public function testEdition(): void
    {
        $this->setGetInfo(['id_extension' => 1]);
        $this->expectOutputRegex("#value='/var/lib/pastell/pastell_cdg59'#");
        $this->getControlerInstance(ExtensionControler::class)->editionAction();
    }

    /**
     * @throws Exception
     */
    public function testDoEdition(): void
    {
        $this->setPostInfo(['id_extension' => 1, 'path' => $this->extension_path]);
        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessage('Extension éditée');
        $this->getControlerInstance(ExtensionControler::class)->doEditionAction();
    }

    /**
     * @throws Exception
     */
    public function testDoEditionPathNotFound(): void
    {
        $this->setPostInfo(['path' => '/foo/bar']);
        $this->expectException(LastErrorException::class);
        $this->expectExceptionMessage("Le chemin « /foo/bar » n'existe pas sur le système de fichier");
        $this->getControlerInstance(ExtensionControler::class)->doEditionAction();
    }

    /**
     * @throws Exception
     */
    public function testDelete(): void
    {
        $this->setPostInfo(['id_extension' => 1]);
        $this->expectException(LastMessageException::class);
        $this->expectExceptionMessage('Extension supprimée');
        $this->getControlerInstance(ExtensionControler::class)->deleteAction();
    }
}
