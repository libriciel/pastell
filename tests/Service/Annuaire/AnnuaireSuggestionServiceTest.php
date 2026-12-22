<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Annuaire;

use AnnuaireGroupeSQL;
use AnnuaireRoleSQL;
use AnnuaireSQL;
use Pastell\Service\Annuaire\AnnuaireSuggestionService;
use PastellTestCase;

final class AnnuaireSuggestionServiceTest extends PastellTestCase
{
    private const ID_E = 1;
    private const ID_E_CHILD = 2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->getObjectInstancier()->getInstance(AnnuaireSQL::class)
            ->add(self::ID_E_CHILD, 'Alice', 'alice@example.invalid');

        $annuaireGroupeSQL = $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
        $annuaireGroupeSQL->add(self::ID_E_CHILD, 'Aquitaine');
        $id_g = $annuaireGroupeSQL->add(self::ID_E, 'Administratifs');
        $annuaireGroupeSQL->tooglePartage($id_g);

        $annuaireRoleSQL = $this->getObjectInstancier()->getInstance(AnnuaireRoleSQL::class);
        $annuaireRoleSQL->add('admin - Service', self::ID_E_CHILD, self::ID_E_CHILD, 'admin');
        $id_r = $annuaireRoleSQL->add('admin - Bourg-en-Bresse', self::ID_E, self::ID_E, 'admin');
        $annuaireRoleSQL->partage($id_r);
    }

    private function getService(): AnnuaireSuggestionService
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireSuggestionService::class);
    }

    public function testGetSuggestions(): void
    {
        self::assertSame(
            [
                "groupe: \"Aquitaine\"\n",
                "role: \"admin - Service\"\n",
                "groupe hérité de Bourg-en-Bresse: \"Administratifs\"\n",
                "rôle hérité de Bourg-en-Bresse: \"admin - Bourg-en-Bresse\"\n",
                '"Alice" <alice@example.invalid>',
            ],
            $this->getService()->getSuggestions(self::ID_E_CHILD, 'A', false)
        );
    }

    public function testGetMailOnlySuggestions(): void
    {
        self::assertSame(
            ['"Alice" <alice@example.invalid>'],
            $this->getService()->getSuggestions(self::ID_E_CHILD, 'A', true)
        );
    }
}
