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
}
