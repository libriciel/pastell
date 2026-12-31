<?php

use PHPUnit\Framework\Attributes\DataProvider;

class ClassificationTest extends PastellTestCase
{
    /**
     * The REST API must keep accepting the value from the request body and from the query string.
     */
    public static function apiCallProvider(): iterable
    {
        yield 'body' => [['classif' => '2.1 Foo'], []];
        yield 'query string' => [[], ['classif' => '2.1 Foo']];
    }

    #[DataProvider('apiCallProvider')]
    public function testPatchFromApi(array $body, array $query): void
    {
        $id_d = $this->createDocument('actes-generique')['id_d'];
        $_GET = $query;
        $_REQUEST = $query;
        try {
            $this->getInternalAPI()->patch("/entite/1/document/$id_d/externalData/classification", $body);
        } finally {
            $_GET = [];
            $_REQUEST = [];
        }
        static::assertSame(
            '2.1 Foo',
            $this->getDonneesFormulaireFactory()->get($id_d)->get('classification')
        );
    }

    public function testClassificationIsPostedWithToken(): void
    {
        $gabarit = $this->getObjectInstancier()->getInstance(Gabarit::class);
        $gabarit->setParameters([
            'classificationActes' => new ClassificationActes(__DIR__ . '/../fixtures/classification.xml'),
            'id_e' => 1,
            'id_d' => 'abc',
            'page' => 0,
            'field' => 'classification',
        ]);
        ob_start();
        $gabarit->render('module/actes/ChoixClassification');
        $html = ob_get_clean();

        static::assertStringContainsString("<form action='Document/doExternalData' method='post'>", $html);
        static::assertStringContainsString('name="csrf_token"', $html);
        static::assertMatchesRegularExpression("#<button[^>]*name='classif'[^>]*value='1\.1 #", $html);
        static::assertStringNotContainsString('doExternalData?', $html);
    }
}
