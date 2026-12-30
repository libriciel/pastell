<?php

use PHPUnit\Framework\Attributes\DataProvider;

class NomemclatureListeTest extends ControlerTestCase
{
    public static function connectorProvider(): iterable
    {
        yield 's2low' => ['s2low'];
        yield 'fakeTdt' => ['fakeTdt'];
    }

    #[DataProvider('connectorProvider')]
    public function testNomenclatureIsSavedThenRemovedOnPost(string $connector): void
    {
        $id_ce = $this->createConnector($connector, 'TdT')['id_ce'];
        $controller = $this->getControlerInstance(ConnecteurControler::class);
        $controller->setServerInfo(['REQUEST_METHOD' => 'POST']);

        foreach (['classification.xml', ''] as $file) {
            $params = ['id_ce' => $id_ce, 'field' => 'nomemclature_file', 'nomemclature_file' => $file];
            $_POST = $params;
            $this->setPostInfo($params);
            try {
                $controller->doExternalDataApiAction();
            } finally {
                $_POST = [];
            }
            static::assertSame(
                $file,
                (string)$this->getConnecteurFactory()->getConnecteurConfig($id_ce)->get('nomemclature_file')
            );
        }
    }

    public function testNomenclatureIsPostedWithToken(): void
    {
        $gabarit = $this->getObjectInstancier()->getInstance(Gabarit::class);
        $gabarit->setParameters([
            'classifCDG' => ['classification.xml'],
            'id_ce' => 12,
            'field' => 'nomemclature_file',
        ]);
        ob_start();
        $gabarit->render('connector/s2low/NomemclatureListeSelect');
        $html = ob_get_clean();

        static::assertStringContainsString("<form action='Connecteur/doExternalData' method='post'>", $html);
        static::assertStringContainsString('name="csrf_token"', $html);
        static::assertStringContainsString("name='nomemclature_file' value='classification.xml'", $html);
        static::assertStringNotContainsString('doExternalData?', $html);
    }
}
