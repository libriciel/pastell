<?php

class AideControlerTest extends ControlerTestCase
{
    /** @var  AideControler $aideControler*/
    private $aideControler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->aideControler = $this->getControlerInstance(AideControler::class);
    }

    /**
     * @throws NotFoundException
     */
    public function testApropos()
    {
        $this->expectOutputRegex("#Journal des modifications#");
        $this->aideControler->AProposAction();
    }

    /**
     * @throws NotFoundException
     */
    public function testAproposVersion(): void
    {
        $version = $this->getObjectInstancier()
            ->getInstance(ManifestFactory::class)
            ->getPastellManifest()
            ->getVersion();
        $this->expectOutputRegex('#<th class="w140">Version</th>\s*<td>' . preg_quote($version, '#') . '</td>#');
        $this->aideControler->AProposAction();
    }

    /**
     * @throws NotFoundException
     */
    public function testRGPD()
    {
        $this->expectOutputRegex("#<h2>RESPONSABLE DU TRAITEMENT</h2>#");
        $this->aideControler->RGPDAction();
    }
}
