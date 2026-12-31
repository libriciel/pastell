<?php

declare(strict_types=1);

namespace Pastell\Tests\Step\Tdt\Acte\ChoiceAction;

use Exception;
use PastellTestCase;
use TypeDossierLoader;

final class ClassificationChoiceActionTest extends PastellTestCase
{
    private const TDT_ACTES_ONLY = 'tdt-actes-only';

    private TypeDossierLoader $typeDossierLoader;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->typeDossierLoader = $this->getObjectInstancier()->getInstance(TypeDossierLoader::class);
        $this->typeDossierLoader->createTypeDossierDefinitionFile(self::TDT_ACTES_ONLY);
    }

    protected function tearDown(): void
    {
        $this->typeDossierLoader->unload();
        parent::tearDown();
    }

    /**
     * @throws Exception
     */
    public function testChosenClassificationIsReadFromSubmittedData(): void
    {
        $documentId = $this->createDocument(self::TDT_ACTES_ONLY)['id_d'];

        $this->getInternalAPI()->patch(
            "/entite/1/document/$documentId/externalData/classification",
            ['classif' => '2.1 Foo']
        );

        self::assertSame(
            '2.1 Foo',
            $this->getDonneesFormulaireFactory()->get($documentId)->get('classification')
        );
    }
}
