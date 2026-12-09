<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\DonneesFormulaire;

use DocumentEmailReponseSQL;
use DocumentEmailSQL;
use Pastell\Service\Document\DocumentEmailRecipientType;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\DonneesFormulaire\DonneesFormulaireAccessService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Utilisateur\UserCreationService;
use PastellTestCase;

final class DonneesFormulaireAccessServiceTest extends PastellTestCase
{
    private DonneesFormulaireAccessService $donneesFormulaireAccessService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->donneesFormulaireAccessService = $this->getObjectInstancier()->getInstance(
            DonneesFormulaireAccessService::class
        );
    }

    public function testHasDocumentDroit(): void
    {
        $id_d = $this->createDocument('test')['id_d'];

        self::assertTrue($this->donneesFormulaireAccessService->hasDocumentDroit(
            self::ID_U_ADMIN,
            self::ID_E_COL,
            $id_d,
            DroitType::EDITION
        ));
        self::assertFalse($this->donneesFormulaireAccessService->hasDocumentDroit(
            self::ID_U_ADMIN,
            self::ID_E_SERVICE,
            $id_d,
            DroitType::EDITION
        ));
    }

    public function testHasDocumentDroitUnknownDocument(): void
    {
        self::assertFalse($this->donneesFormulaireAccessService->hasDocumentDroit(
            self::ID_U_ADMIN,
            self::ID_E_COL,
            'unknown',
            DroitType::LECTURE
        ));
    }

    public function testHasConnecteurDroit(): void
    {
        $id_ce = (int) $this->createConnector('test', 'Test')['id_ce'];

        self::assertTrue(
            $this->donneesFormulaireAccessService->hasConnecteurDroit(self::ID_U_ADMIN, $id_ce, DroitType::EDITION)
        );
        self::assertFalse(
            $this->donneesFormulaireAccessService->hasConnecteurDroit(self::ID_U_ADMIN, 999999, DroitType::EDITION)
        );
    }

    public function testResponseInheritsEmailDroit(): void
    {
        $key = $this->createDocumentEmailKey();
        $id_d_reponse = $this->createResponseDocument($key);

        self::assertTrue($this->donneesFormulaireAccessService->hasDocumentDroit(
            self::ID_U_ADMIN,
            self::ID_E_COL,
            $id_d_reponse,
            DroitType::EDITION
        ));
    }

    public function testHasDocumentAccessWithKey(): void
    {
        $key = $this->createDocumentEmailKey();
        $id_d_reponse = $this->createResponseDocument($key);
        $id_u = $this->getObjectInstancier()->getInstance(UserCreationService::class)
            ->create('no_role', 'no_role@example.invalid', 'user', 'user', self::ID_E_COL);

        self::assertTrue(
            $this->donneesFormulaireAccessService->hasDocumentAccess(
                $id_u,
                self::ID_E_COL,
                $id_d_reponse,
                $key,
                DroitType::EDITION
            )
        );
        self::assertFalse(
            $this->donneesFormulaireAccessService->hasDocumentAccess(
                $id_u,
                self::ID_E_COL,
                $id_d_reponse,
                'wrong',
                DroitType::EDITION
            )
        );
    }

    public function testAnonymousDocumentAccess(): void
    {
        $key = $this->createDocumentEmailKey();
        $id_d_reponse = $this->createResponseDocument($key);

        self::assertTrue($this->donneesFormulaireAccessService->hasDocumentAccess(
            null,
            self::ID_E_SERVICE,
            $id_d_reponse,
            $key,
            DroitType::EDITION
        ));
        self::assertFalse($this->donneesFormulaireAccessService->hasDocumentAccess(
            null,
            self::ID_E_SERVICE,
            $id_d_reponse,
            'wrong',
            DroitType::EDITION
        ));
    }

    public function testAnonymousConnecteurDroit(): void
    {
        $id_ce = (int) $this->createConnector('test', 'Test')['id_ce'];

        self::assertFalse(
            $this->donneesFormulaireAccessService->hasConnecteurDroit(null, $id_ce, DroitType::EDITION)
        );
    }

    private function createDocumentEmailKey(): string
    {
        $id_d = $this->createDocument('mailsec-bidir')['id_d'];
        return $this->getObjectInstancier()->getInstance(DocumentEmailService::class)
            ->addRecipient($id_d, 'johndoe@example.invalid', DocumentEmailRecipientType::TO);
    }

    private function createResponseDocument(string $key): string
    {
        $id_de = $this->getObjectInstancier()->getInstance(DocumentEmailSQL::class)->getByKey($key)['id_de'];
        $id_d_reponse = $this->createDocument('test', self::ID_E_SERVICE)['id_d'];
        $this->getObjectInstancier()->getInstance(DocumentEmailReponseSQL::class)
            ->addDocumentReponseId($id_de, $id_d_reponse);
        return $id_d_reponse;
    }
}
