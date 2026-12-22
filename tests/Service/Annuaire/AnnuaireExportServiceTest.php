<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Annuaire;

use AnnuaireGroupeSQL;
use AnnuaireSQL;
use Pastell\Service\Annuaire\AnnuaireExportService;
use PastellTestCase;
use SQLQuery;

class AnnuaireExportServiceTest extends PastellTestCase
{
    private function getService(): AnnuaireExportService
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireExportService::class);
    }

    private function getAnnuaireSQL(): AnnuaireSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireSQL::class);
    }

    private function getAnnuaireGroupsSQL(): AnnuaireGroupeSQL
    {
        return $this->getObjectInstancier()->getInstance(AnnuaireGroupeSQL::class);
    }

    public function testVide(): void
    {
        static::assertEmpty($this->getService()->export(1));
    }

    public function testOne(): void
    {
        $this->getAnnuaireSQL()->add(1, 'Eric Pommateau', 'eric@example.invalid');
        static::assertSame("eric@example.invalid,\"Eric Pommateau\"\n", $this->getService()->export(1));
    }

    public function testTwo(): void
    {
        $this->getAnnuaireSQL()->add(1, 'Eric Pommateau', 'eric@example.invalid');
        $this->getAnnuaireSQL()->add(1, 'Toto', 'toto@example.invalid');
        static::assertSame(
            "eric@example.invalid,\"Eric Pommateau\"\ntoto@example.invalid,Toto\n",
            $this->getService()->export(1)
        );
    }

    public function testGroupe(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(1, 'Eric Pommateau', 'eric@example.invalid');
        $this->getAnnuaireGroupsSQL()->addToGroupe(2, $id_a);
        static::assertSame("eric@example.invalid,\"Eric Pommateau\",Elu\n", $this->getService()->export(1));
    }

    public function testGroupesByContact(): void
    {
        $id_a_alice = $this->getAnnuaireSQL()->add(1, 'Alice', 'alice@example.invalid');
        $this->getAnnuaireSQL()->add(1, 'Bob', 'bob@example.invalid');
        $id_a_chloe = $this->getAnnuaireSQL()->add(1, 'Chloe', 'chloe@example.invalid');
        $this->getAnnuaireGroupsSQL()->addToGroupe(1, $id_a_alice);
        $this->getAnnuaireGroupsSQL()->addToGroupe(2, $id_a_chloe);

        self::assertSame(
            "alice@example.invalid,Alice,\"Mon groupe\"\nbob@example.invalid,Bob\nchloe@example.invalid,Chloe,Elu\n",
            $this->getService()->export(1)
        );
    }

    public function test2Groupe(): void
    {
        $id_a = $this->getAnnuaireSQL()->add(1, 'Eric Pommateau', 'eric@example.invalid');
        $this->getAnnuaireGroupsSQL()->addToGroupe(1, $id_a);
        $this->getAnnuaireGroupsSQL()->addToGroupe(2, $id_a);
        static::assertSame(
            "eric@example.invalid,\"Eric Pommateau\",Elu,\"Mon groupe\"\n",
            $this->getService()->export(1)
        );
    }
}
