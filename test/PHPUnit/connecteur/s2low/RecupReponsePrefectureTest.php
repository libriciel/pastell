<?php

class RecupReponsePrefectureTest extends PastellTestCase
{
    use CurlUtilitiesTestTrait;

    /**
     * @throws NotFoundException
     */
    public function testLinksBetweenActes()
    {
        $acte_id_e = 2;
        $uniqueId = '034-491011698-20190829-201908291002-AI';

        $acteDocument = $this->createDocument('actes-generique', $acte_id_e);
        $this->configureDocument(
            $acteDocument['id_d'],
            ['acte_unique_id' => $uniqueId],
            $acte_id_e
        );

        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "$uniqueId",
    "last_status_id": "21"
  }
]
EOT,
            '/modules/actes/actes_transac_get_document.php?id=3267' =>
                file_get_contents(__DIR__ . '/fixtures/reponse_prefecture.tar.gz'),
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3267' => true,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        $this->associateFluxWithConnector($s2low['id_ce'], "actes-generique", "TdT", $acte_id_e);

        $this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture');

        $this->assertLastMessage('1 réponse de la préfecture a été récupérée.');

        $documents = $this->getInternalAPI()->get('/entite/' . $acte_id_e . '/document?type=actes-reponse-prefecture');
        $reponsePrefectureIdDocument = $documents[0]['id_d'];

        $reponsePrefectureDocument = $this->getDonneesFormulaireFactory()->get($reponsePrefectureIdDocument);

        $this->assertSame(
            sprintf('%s/Document/detail?id_d=%s&id_e=%s', $this->getSiteBase(), $acteDocument['id_d'], $acte_id_e),
            $reponsePrefectureDocument->get('url_acte')
        );

        $acteDocument = $this->getDonneesFormulaireFactory()->get($acteDocument['id_d']);
        $this->assertSame('1', $acteDocument->get('has_reponse_prefecture'));
        $this->assertSame(
            json_encode([
                2 => sprintf("/Document/detail?id_d=%s&id_e=%s", $reponsePrefectureDocument->id_d, $acte_id_e)
            ]),
            $acteDocument->getFileContent('reponse_prefecture_file')
        );
    }

    /**
     * @throws NotFoundException
     */
    public function testWhenThereIsNoActes()
    {
        $uniqueId = '034-491011698-20190829-201908291002-AI';
        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "$uniqueId",
    "last_status_id": "21"
  }
]
EOT,
            '/modules/actes/actes_transac_get_document.php?id=3267' =>
                file_get_contents(__DIR__ . '/fixtures/reponse_prefecture.tar.gz'),
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3267' => true,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        $this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture');

        $this->assertLastMessage('1 réponse de la préfecture a été récupérée.');

        $documents = $this->getInternalAPI()
            ->get('/entite/' . self::ID_E_COL . '/document?type=actes-reponse-prefecture');
        $reponsePrefectureIdDocument = $documents[0]['id_d'];

        $reponsePrefectureDocument = $this->getDonneesFormulaireFactory()->get($reponsePrefectureIdDocument);

        $this->assertFalse($reponsePrefectureDocument->get('url_acte'));
    }

    public function testNoDocumentWhenDownloadFails(): void
    {
        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "034-491011698-20190829-201908291002-AI",
    "last_status_id": "21"
  }
]
EOT,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        self::assertFalse($this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture'));

        self::assertSame(
            [],
            $this->getInternalAPI()->get('/entite/' . self::ID_E_COL . '/document?type=actes-reponse-prefecture')
        );
    }

    /**
     * @throws NotFoundException
     */
    public function testSecondReponseKeepsArchive(): void
    {
        $acte_id_e = 2;
        $uniqueId = '034-491011698-20190829-201908291002-AI';
        $archive = file_get_contents(__DIR__ . '/fixtures/reponse_prefecture.tar.gz');

        $acteDocument = $this->createDocument('actes-generique', $acte_id_e);
        $this->configureDocument($acteDocument['id_d'], ['acte_unique_id' => $uniqueId], $acte_id_e);

        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "3",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "$uniqueId",
    "last_status_id": "21"
  },
  {
    "id": "3268",
    "type": "4",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "$uniqueId",
    "last_status_id": "21"
  }
]
EOT,
            '/modules/actes/actes_transac_get_document.php?id=3267' => $archive,
            '/modules/actes/actes_transac_get_document.php?id=3268' => $archive,
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3267' => true,
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3268' => true,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        $this->associateFluxWithConnector($s2low['id_ce'], 'actes-generique', 'TdT', $acte_id_e);
        $this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture');

        $this->assertLastMessage('2 réponses de la préfecture ont été récupérées.');
        $documents = $this->getInternalAPI()->get('/entite/' . $acte_id_e . '/document?type=actes-reponse-prefecture');
        self::assertCount(2, $documents);
        foreach ($documents as $document) {
            $reponsePrefectureDocument = $this->getDonneesFormulaireFactory()->get($document['id_d']);
            self::assertSame($archive, $reponsePrefectureDocument->getFileContent('reponse_prefecture'));
            self::assertNotEmpty($reponsePrefectureDocument->get('reponse_prefecture_unzip'));
        }
    }

    /**
     * @throws NotFoundException
     */
    public function testInvalidReponseIsSkipped(): void
    {
        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": null,
    "last_status_id": "21"
  },
  {
    "id": "3268",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "034-491011698-20190829-201908291002-AI",
    "last_status_id": "21"
  }
]
EOT,
            '/modules/actes/actes_transac_get_document.php?id=3267' =>
                file_get_contents(__DIR__ . '/fixtures/reponse_prefecture.tar.gz'),
            '/modules/actes/actes_transac_get_document.php?id=3268' =>
                file_get_contents(__DIR__ . '/fixtures/reponse_prefecture.tar.gz'),
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3268' => true,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        self::assertFalse($this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture'));

        $this->assertLastMessage(
            "1 réponse(s) de la préfecture récupérée(s), 1 en erreur :\n" .
            "Réponse de la préfecture 3267 : L'identifiant unique de l'acte est absent"
        );
        $documents = $this->getInternalAPI()
            ->get('/entite/' . self::ID_E_COL . '/document?type=actes-reponse-prefecture');
        self::assertCount(1, $documents);
        self::assertSame(
            '3268',
            $this->getDonneesFormulaireFactory()->get($documents[0]['id_d'])->get('transaction_id')
        );
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function testSymbolicLinkInArchiveIsNotCopied(): void
    {
        $tmpFolder = new TmpFolder();
        $tmp_folder = $tmpFolder->create();
        $secretFile = $tmp_folder . '/secret.txt';
        \file_put_contents($secretFile, 'local secret');
        $archiveContent = $tmp_folder . '/content';
        \mkdir($archiveContent);
        \file_put_contents($archiveContent . '/reponse.pdf', 'reponse');
        \symlink($secretFile, $archiveContent . '/leak.txt');
        $archive = $tmp_folder . '/reponse.tar.gz';
        \exec(
            \sprintf('tar -czf %s -C %s .', \escapeshellarg($archive), \escapeshellarg($archiveContent)),
            $output,
            $returnCode
        );
        self::assertSame(0, $returnCode);

        $this->mockCurl([
            '/admin/users/api-list-login.php' => true,
            '/modules/actes/api/list_document_prefecture.php' => <<<EOT
[
  {
    "id": "3267",
    "type": "2",
    "related_transaction_id": "3266",
    "number": "201908291002",
    "unique_id": "034-491011698-20190829-201908291002-AI",
    "last_status_id": "21"
  }
]
EOT,
            '/modules/actes/actes_transac_get_document.php?id=3267' => \file_get_contents($archive),
            '/modules/actes/api/document_prefecture_mark_as_read.php?transaction_id=3267' => true,
        ]);

        $s2low = $this->createConnector('s2low', 's2low');
        $this->triggerActionOnConnector($s2low['id_ce'], 'recup-reponse-prefecture');
        $tmpFolder->delete($tmp_folder);

        $documents = $this->getInternalAPI()
            ->get('/entite/' . self::ID_E_COL . '/document?type=actes-reponse-prefecture');
        $reponsePrefectureDocument = $this->getDonneesFormulaireFactory()->get($documents[0]['id_d']);

        $unzippedFiles = $reponsePrefectureDocument->get('reponse_prefecture_unzip');
        self::assertSame(['reponse.pdf'], $unzippedFiles);
        self::assertSame('reponse', $reponsePrefectureDocument->getFileContent('reponse_prefecture_unzip'));
    }
}
