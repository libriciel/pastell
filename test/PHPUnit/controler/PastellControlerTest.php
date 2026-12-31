<?php

use Pastell\Service\Entite\EntityCreationService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Entite\EntityType;
use Pastell\Service\Utilisateur\PasswordInvalidationService;

class PastellControlerTest extends ControlerTestCase
{
    public function testsetNavigationInfo()
    {
        $pastellControler = $this->getControlerInstance(PastellControler::class);
        $pastellControler->setNavigationInfo(0, 'test');
        $this->assertCount(1, $pastellControler->getViewParameterByKey('navigation'));
        $this->assertEquals(
            "Bourg-en-Bresse",
            $pastellControler->getViewParameterByKey('navigation')[0]['children'][0]['denomination']
        );
    }

    public function testsetNavigationInfoSubNav()
    {
        $pastellControler = $this->getControlerInstance(PastellControler::class);
        $pastellControler->setNavigationInfo(1, 'test');
        $this->assertCount(2, $pastellControler->getViewParameterByKey('navigation'));
        $this->assertEquals(
            "Bourg-en-Bresse",
            $pastellControler->getViewParameterByKey('navigation')[1]['name']
        );
    }

    public function testsetNavigationInfoSubSubNav()
    {
        $pastellControler = $this->getControlerInstance(PastellControler::class);
        $pastellControler->setNavigationInfo(2, 'test');
        $this->assertCount(3, $pastellControler->getViewParameterByKey('navigation'));
        $this->assertEquals(
            "CCAS",
            $pastellControler->getViewParameterByKey('navigation')[2]['name']
        );
    }

    /**
     * @throws UnrecoverableException
     */
    public function testSetNavigationWhenUserHasNoEntiteLectureRight(): void
    {
        $entityCreationService = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $entityCreationService->create('Nouvelle entité', '000000000');

        $this->authenticateNewUserWithPermission([DroitService::getDroitFor('helios-generique', DroitType::EDITION)], 1);

        $pastellControler = $this->getObjectInstancier()->getInstance(PastellControler::class);

        $pastellControler->setNavigationInfo(0, 'test');
        static::assertCount(1, $pastellControler->getViewParameterByKey('navigation')[0]['children']);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testSetNavigationWhenUserHasNoRightAtAll(): void
    {
        $entityCreationService = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $entityCreationService->create('Nouvelle entité', '000000000');

        $this->authenticateNewUserWithPermission([DroitService::getDroitFor('helios-generique', DroitType::EDITION)], 1);

        $pastellControler = $this->getObjectInstancier()->getInstance(PastellControler::class);

        $pastellControler->setNavigationInfo(0, 'test');
        static::assertCount(1, $pastellControler->getViewParameterByKey('navigation')[0]['children']);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testSetNavigationWhenUserHasNoRightOnSecondLevel(): void
    {
        $entityCreationService = $this->getObjectInstancier()->getInstance(EntityCreationService::class);
        $id_e_fille = $entityCreationService->create('Nouvelle entité', '000000000', EntityType::COLLECTIVITE->value, 2);

        $id_e_fille2 = $entityCreationService->create(
            'Nouvelle entité 2',
            '000000000',
            EntityType::COLLECTIVITE->value,
            2
        );

        $this->authenticateNewUserWithPermission([DroitService::getDroitFor('helios-generique', DroitType::EDITION)], $id_e_fille);

        $pastellControler = $this->getObjectInstancier()->getInstance(PastellControler::class);
        $pastellControler->setNavigationInfo($id_e_fille, 'test');
        static::assertCount(1, $pastellControler->getViewParameterByKey('navigation')[1]['same_level_entities']);
        static::assertEquals(
            'Nouvelle entité',
            $pastellControler->getViewParameterByKey('navigation')[1]['same_level_entities'][0]['denomination']
        );
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function testSessionInvalidated(): void
    {
        $_SERVER['REQUEST_URI'] = '/Document/index';
        $_SESSION[CSRFToken::TOKEN_NAME] = 'token';
        $this->getObjectInstancier()->getInstance(CSRFToken::class)->setSession($_SESSION);
        $pastellControler = $this->getControlerInstance(PastellControler::class);
        $this->getObjectInstancier()->getInstance(PasswordInvalidationService::class)->invalidate(1);

        try {
            $pastellControler->_beforeAction();
            self::fail('A redirection was expected');
        } catch (LastErrorException $lastErrorException) {
            self::assertStringContainsString('Votre session a été invalidée', $lastErrorException->getMessage());
        }
        self::assertFalse($this->getObjectInstancier()->getInstance(Authentification::class)->isConnected());
        self::assertArrayNotHasKey(CSRFToken::TOKEN_NAME, $_SESSION);
    }
}
