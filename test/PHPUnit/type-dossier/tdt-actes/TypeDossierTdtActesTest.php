<?php

use Pastell\Service\Document\DocumentActionService;

class TypeDossierTdtActesTest extends PastellTestCase
{
    public const TDT_ACTES_ONLY = 'tdt-actes-only';

    private TypeDossierLoader $typeDossierLoader;
    private string $dataDir;

    /**
     * @throws Exception
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->typeDossierLoader = $this->getObjectInstancier()->getInstance(TypeDossierLoader::class);
        $this->dataDir = $this->getObjectInstancier()->getInstance('data_dir');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->typeDossierLoader->unload();
    }

    /**
     * @throws TypeDossierException
     * @throws NotFoundException
     * @throws DonneesFormulaireException
     * @throws Exception
     */
    public function testEtapeTdtActes(): void
    {
        $this->typeDossierLoader->createTypeDossierDefinitionFile(self::TDT_ACTES_ONLY);

        $info_connecteur = $this->createConnector('fakeTdt', 'Bouchon Tdt');

        $connecteurInfo = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire(
            $info_connecteur['id_ce']
        );

        $connecteurInfo->addFileFromCopy(
            'classification_file',
            'classifiction.xml',
            $this->dataDir . '/connector/fakeTdt/classification.xml'
        );

        $this->associateFluxWithConnector($info_connecteur['id_ce'], self::TDT_ACTES_ONLY, 'TdT');

        $id_d = $this->createDocument(self::TDT_ACTES_ONLY)['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $donneesFormulaire->setTabData(['titre' => 'Foo']);
        $donneesFormulaire->addFileFromData('fichier', 'fichier.txt', 'bar');

        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "orientation")
        );
        $this->assertLastMessage("sélection automatique de l'action suivante");

        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "send-tdt")
        );
        $this->assertLastMessage("Le document a été envoyé au contrôle de légalité");

        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "verif-tdt")
        );
        $this->assertLastMessage("L'acquittement du contrôle de légalité a été reçu.");

        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "orientation")
        );
        $this->assertLastMessage("sélection automatique de l'action suivante");

        $this->assertLastDocumentAction('termine', $id_d);

        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "annulation-tdt")
        );
        $this->assertLastMessage("Une notification d'annulation a été envoyée au contrôle de légalité");
        $this->assertTrue(
            $this->triggerActionOnDocument($id_d, "verif-annulation-tdt")
        );
        $this->assertLastMessage("L'acquittement pour l'annulation de l'acte a été reçu.");
        $this->assertLastDocumentAction('annuler-tdt', $id_d);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage("L'action « tamponner-tdt »  n'est pas permise : no-action n'est pas vérifiée");
        $this->getInternalAPI()->post("/entite/1/document/$id_d/action/tamponner-tdt");
    }

    /**
     * @throws TypeDossierException
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testBatchTeletransmissionAndReturn(): void
    {
        $this->typeDossierLoader->createTypeDossierDefinitionFile(self::TDT_ACTES_ONLY);
        $connector = $this->createConnector('fakeTdt', 'Bouchon Tdt');
        $this->associateFluxWithConnector($connector['id_ce'], self::TDT_ACTES_ONLY, 'TdT');
        $id_d_list = [
            $this->createDocument(self::TDT_ACTES_ONLY)['id_d'],
            $this->createDocument(self::TDT_ACTES_ONLY)['id_d'],
        ];

        ob_start();
        try {
            $this->getObjectInstancier()->getInstance(ActionExecutorFactory::class)
                ->executeLotDocument(self::ID_E_COL, self::ID_U_ADMIN, $id_d_list, 'teletransmission-tdt');
            static::fail('The batch teletransmission must redirect to the TdT');
        } catch (Exception $e) {
            static::assertSame('Exit called with code 0', $e->getMessage());
        } finally {
            $contents = ob_get_clean();
        }
        static::assertStringContainsString(
            urlencode(
                "/Document/retourTeletransmission?id_d[]=$id_d_list[0]&id_d[]=$id_d_list[1]&type="
                . self::TDT_ACTES_ONLY . '&id_e=1&action=return-teletransmission-tdt'
            ),
            $contents
        );
        foreach ($id_d_list as $id_d) {
            $this->assertLastDocumentAction('teletransmission-tdt', $id_d);
        }

        $message = $this->getObjectInstancier()->getInstance(DocumentActionService::class)
            ->executeTeletransmissionReturn(
                self::ID_E_COL,
                self::ID_U_ADMIN,
                self::TDT_ACTES_ONLY,
                $id_d_list,
                'return-teletransmission-tdt'
            );

        static::assertSame(
            'Le document «  » a été télétransmis<br/>Le document «  » a été télétransmis<br/>',
            $message
        );
        foreach ($id_d_list as $id_d) {
            $this->assertLastDocumentAction('send-tdt', $id_d);
        }
    }
}
