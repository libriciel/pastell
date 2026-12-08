<?php

namespace Pastell\Tests\Service\Connecteur;

use AuthenticationConnecteur;
use Exception;
use FluxEntiteSQL;
use LDAPVerification;
use SQLQuery;
use Pastell\Service\Connecteur\ConnecteurActionService;
use Pastell\Service\Connecteur\ConnecteurAssociationService;
use Pastell\Service\Utilisateur\MfaService;
use PastellTestCase;
use Random\RandomException;
use UnrecoverableException;

class ConnecteurAssociationServiceTest extends PastellTestCase
{
    private const int ID_U_ERIC = 2;

    private function getConnecteurAssociationService(): ConnecteurAssociationService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurAssociationService::class);
    }

    private function getFluxEntiteSQL(): FluxEntiteSQL
    {
        return $this->getObjectInstancier()->getInstance(FluxEntiteSQL::class);
    }

    private function getConnecteurActionService(): ConnecteurActionService
    {
        return $this->getObjectInstancier()->getInstance(ConnecteurActionService::class);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testAddConnecteurWithSameType(): void
    {
        $id_fe = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, 1, 'signature', 0, 'actes-generique');
        static::assertSame(1, $this->getFluxEntiteSQL()->getConnecteurById($id_fe)['id_ce']);

        static::assertSame(
            "Association au type de dossier actes-generique en position 1 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe(1)[0]['message']
        );
    }

    /**
     * @throws UnrecoverableException
     */
    public function testAddConnecteurWithSameTypeWithoutNumSameType(): void
    {
        $id_fe_1 = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, 1, 'signature', 0, 'actes-generique');

        $id_ce_2 = $this->createConnector('iParapheur', 'Connecteur i-Parapheur')['id_ce'];
        static::assertSame(
            'Le connecteur iParapheur « Connecteur i-Parapheur » a été créé',
            $this->getConnecteurActionService()->getByIdCe($id_ce_2)[0]['message']
        );

        $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $id_ce_2, 'signature', 0, 'actes-generique');

        static::assertFalse($this->getFluxEntiteSQL()->getConnecteurById($id_fe_1));
        static::assertSame(
            "Dissociation du type de dossier actes-generique en position 1 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe(1)[0]['message']
        );
        static::assertSame(
            "Association au type de dossier actes-generique en position 1 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe($id_ce_2)[0]['message']
        );
    }

    /**
     * @throws UnrecoverableException
     */
    public function testGetConnecteurWithSameType(): void
    {
        $id_fe_1 = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, 1, 'signature', 0, 'actes-generique');

        $id_ce_2 = $this->createConnector('iParapheur', 'Connecteur i-Parapheur')['id_ce'];
        $id_fe_2 = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $id_ce_2, 'signature', 0, 'actes-generique', 1);
        static::assertSame(
            "Association au type de dossier actes-generique en position 2 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe($id_ce_2)[0]['message']
        );

        static::assertSame(
            $id_fe_1,
            $this->getFluxEntiteSQL()->getConnecteur(1, 'actes-generique', 'signature', 0)['id_fe']
        );
        static::assertSame(
            $id_fe_2,
            $this->getFluxEntiteSQL()->getConnecteur(1, 'actes-generique', 'signature', 1)['id_fe']
        );
        static::assertSame(
            1,
            $this->getFluxEntiteSQL()->getConnecteurId(1, 'actes-generique', 'signature', 0)
        );
        static::assertEquals(
            $id_ce_2,
            $this->getFluxEntiteSQL()->getConnecteurId(1, 'actes-generique', 'signature', 1)
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testDeleteConnecteurAssociationById_fe(): void
    {
        $id_fe = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, 1, 'signature', 0, 'actes-generique');
        static::assertSame(
            "Association au type de dossier actes-generique en position 1 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe(1)[0]['message']
        );

        $this->getConnecteurAssociationService()->deleteConnecteurAssociationById_fe($id_fe);
        static::assertSame(
            "Dissociation du type de dossier actes-generique en position 1 du type de connecteur signature pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe(1)[0]['message']
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testHeritageConnecteurEntiteRacine(): void
    {

        $id_ce = $this->createConnector(
            'transformation-generique',
            'Connecteur transformation-generique entité racine',
            0,
            0
        )['id_ce'];
        $connecteurConfig = $this->getDonneesFormulaireFactory()->getConnecteurEntiteFormulaire($id_ce);
        $connecteurConfig->addFileFromData(
            'definition',
            'definition.json',
            '{"foo": "bar"}',
        );

        $id_fe = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $id_ce, 'transformation', 0, 'ls-document-pdf');

        static::assertSame(
            "Association au type de dossier ls-document-pdf en position 1 du type de connecteur transformation pour l'entité id_e = 1",
            $this->getConnecteurActionService()->getByIdCe($id_ce)[0]['message']
        );
        static::assertSame(
            $id_fe,
            $this->getFluxEntiteSQL()->getConnecteur(1, 'ls-document-pdf', 'transformation', 0)['id_fe']
        );
        static::assertEquals(
            $id_ce,
            $this->getFluxEntiteSQL()->getConnecteurId(1, 'ls-document-pdf', 'transformation', 0)
        );

        $id_d = $this->createDocument('ls-document-pdf')['id_d'];
        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        $donneesFormulaire->setTabData(['libelle' => 'LIBELLE']);
        $donneesFormulaire->addFileFromCopy(
            'document',
            'vide.pdf',
            __DIR__ . "./../fixtures/vide.pdf"
        );

        $this->triggerActionOnDocument($id_d, 'orientation');
        $this->assertLastMessage("sélection automatique de l'action suivante");

        $this->triggerActionOnDocument($id_d, 'transformation');
        $this->assertLastMessage('Transformation terminée');

        $donneesFormulaire = $this->getDonneesFormulaireFactory()->get($id_d);
        static::assertSame('bar', $donneesFormulaire->get('foo'));
    }

    /**
     * @throws UnrecoverableException
     */
    public function testNoTypeDossierAssociation(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le type de dossier est manquant.");
        $this->getConnecteurAssociationService()->addConnecteurAssociation(1, 1);
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testMigrateConnecteurAssociation(): void
    {
        $id_ce_source = $this->createConnector('iParapheur', 'Connecteur source')['id_ce'];
        $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $id_ce_source, 'signature', 0, 'ls-document-pdf');

        $id_ce_target = $this->createConnector('iparapheur-rest', 'Connecteur cible')['id_ce'];

        $count = $this->getConnecteurAssociationService()
            ->migrateConnecteurAssociation($id_ce_source, $id_ce_target);

        static::assertSame(1, $count);
        static::assertSame(
            (int)$id_ce_target,
            $this->getFluxEntiteSQL()->getConnecteurId(1, 'ls-document-pdf', 'signature', 0)
        );
    }

    public function testMigrateConnecteurAssociationWithDifferentTypes(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Les connecteurs ne sont pas du même type : signature (source) vs GED (cible)');

        $id_ce_source = $this->createConnector('iParapheur', 'Connecteur source')['id_ce'];
        $id_ce_target = $this->createConnector('depot-sftp', 'Connecteur cible')['id_ce'];

        $this->getConnecteurAssociationService()
            ->migrateConnecteurAssociation($id_ce_source, $id_ce_target);
    }

    /**
     *
     * @throws UnrecoverableException
     */
    public function testAddConnectorFromAnotherEntityIsForbidden(): void
    {
        $connectorId = $this->createConnector('fakeIparapheur', 'Connecteur entité 2', 2)['id_ce'];

        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le connecteur $connectorId n'est pas candidat à l'association pour l'entité 1");
        $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $connectorId, 'signature', 0, 'actes-generique');
    }

    /**
     * @throws UnrecoverableException
     */
    public function testAddNonExistingConnectorIsForbidden(): void
    {
        $connectorId = 9999999;
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("Le connecteur $connectorId n'existe pas");
        $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(1, $connectorId, 'signature', 0, 'actes-generique');
    }

    /**
     * A global connector (owned by the root entity 0) must be associable to the
     * root entity itself — this is the bootstrap path (installHorodateur).
     * Regression test: a real install has no entite_ancetre row for entity 0.
     *
     * @throws UnrecoverableException
     */
    public function testAddGlobalConnecteurToRootEntityIsAllowed(): void
    {
        $id_ce = $this->createConnector('horodateur-interne', 'Horodateur global', 0, 1)['id_ce'];

        // Reproduce a real install where the root entity 0 has no entite_ancetre row
        // (done after creating the connector, which goes through the droit-checked API).
        $this->getObjectInstancier()
            ->getInstance(SQLQuery::class)
            ->query('DELETE FROM entite_ancetre WHERE id_e = 0');

        $id_fe = $this->getConnecteurAssociationService()
            ->addConnecteurAssociation(0, $id_ce);

        static::assertGreaterThan(0, $id_fe);
    }

    private function getMfaService(): MfaService
    {
        return $this->getObjectInstancier()->getInstance(MfaService::class);
    }

    /**
     * @throws RandomException
     * @throws UnrecoverableException
     */
    private function enableMfaWithRecoveryCodes(int $id_u): void
    {
        $this->enableMfa($id_u);
        $this->getMfaService()->regenerateRecoveryCodes($id_u);
    }

    /**
     * @throws UnrecoverableException
     * @throws RandomException
     */
    public function testAuthenticationDeletesMfa(): void
    {
        $this->enableMfaWithRecoveryCodes(self::ID_U_ADMIN);
        $this->enableMfaWithRecoveryCodes(self::ID_U_ERIC);
        $id_ce = $this->createConnector('cas-authentication', 'CAS', 0)['id_ce'];

        $this->getConnecteurAssociationService()->addConnecteurAssociation(0, $id_ce, AuthenticationConnecteur::CONNECTEUR_TYPE_ID);

        static::assertFalse($this->getMfaService()->isEnabled(self::ID_U_ERIC));
        static::assertSame(0, $this->getMfaService()->countRemainingRecoveryCodes(self::ID_U_ERIC));
        static::assertTrue($this->getMfaService()->isEnabled(self::ID_U_ADMIN));
        static::assertSame(10, $this->getMfaService()->countRemainingRecoveryCodes(self::ID_U_ADMIN));
        static::assertNotEmpty(
            $this->getJournalConsultationService()->getList(recherche: 'double authentification supprimée')
        );
    }

    /**
     * @throws UnrecoverableException
     * @throws RandomException
     */
    public function testOtherTypeKeepsMfa(): void
    {
        $this->enableMfaWithRecoveryCodes(self::ID_U_ERIC);
        $id_ce = $this->createConnector('ldap-verification', 'LDAP', 0)['id_ce'];

        $this->getConnecteurAssociationService()->addConnecteurAssociation(0, $id_ce, LDAPVerification::CONNECTEUR_TYPE_ID);

        static::assertTrue($this->getMfaService()->isEnabled(self::ID_U_ERIC));
    }

    public function testGetUniqueAssociatedFlux(): void
    {
        self::assertSame('actes-generique', $this->getConnecteurAssociationService()->getUniqueAssociatedFlux(1, 1));
    }

    /**
     * @throws UnrecoverableException
     * @throws Exception
     */
    public function testUniqueFluxSeveralAssociations(): void
    {
        $this->getConnecteurAssociationService()->addConnecteurAssociation(1, 1, 'signature', 0, 'mailsec');

        self::assertNull($this->getConnecteurAssociationService()->getUniqueAssociatedFlux(1, 1));
    }

    public function testUniqueFluxWithoutAssociation(): void
    {
        self::assertNull($this->getConnecteurAssociationService()->getUniqueAssociatedFlux(1, 2));
    }
}
