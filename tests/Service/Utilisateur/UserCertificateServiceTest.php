<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use Pastell\Utilities\Certificate;
use PastellTestCase;
use UtilisateurSQL;

final class UserCertificateServiceTest extends PastellTestCase
{
    private function getUserCertificateService(): UserCertificateService
    {
        return $this->getObjectInstancier()->getInstance(UserCertificateService::class);
    }

    private function getUtilisateurSQL(): UtilisateurSQL
    {
        return $this->getObjectInstancier()->getInstance(UtilisateurSQL::class);
    }

    public function testSetCertificate(): void
    {
        $certificate = new Certificate(
            file_get_contents(__DIR__ . '/../../Utilities/fixtures/autorite-cert.pem') ?: ''
        );

        self::assertTrue($this->getUserCertificateService()->setCertificate(1, $certificate));
        self::assertSame($certificate->getMD5(), $this->getUtilisateurSQL()->getInfo(1)['certificat_verif_number']);
    }

    public function testSetInvalidCertificate(): void
    {
        self::assertFalse($this->getUserCertificateService()->setCertificate(1, new Certificate('invalid')));
        self::assertSame('', (string)$this->getUtilisateurSQL()->getInfo(1)['certificat_verif_number']);
    }

    public function testCertificateLifecycle(): void
    {
        $certificate = new Certificate(
            file_get_contents(__DIR__ . '/../../Utilities/fixtures/autorite-cert.pem') ?: ''
        );
        $userCertificateService = $this->getUserCertificateService();
        $userCertificateService->setCertificate(self::ID_U_ADMIN, $certificate);

        self::assertSame(1, $userCertificateService->countByCertificate($certificate->getMD5()));
        $user_list = $userCertificateService->getAllByCertificate($certificate->getMD5(), 0, 10);
        self::assertSame(self::ID_U_ADMIN, (int)$user_list[0]['id_u']);

        $userCertificateService->removeCertificate(self::ID_U_ADMIN);
        self::assertSame(0, $userCertificateService->countByCertificate($certificate->getMD5()));
    }

    public function testGetReadableByCertificate(): void
    {
        $certificate = new Certificate(
            file_get_contents(__DIR__ . '/../../Utilities/fixtures/autorite-cert.pem') ?: ''
        );
        $userCertificateService = $this->getUserCertificateService();
        $userCertificateService->setCertificate(self::ID_U_ADMIN, $certificate);
        $this->getObjectInstancier()->getInstance(UtilisateurRoleService::class)->removeAllRoles(2);

        self::assertCount(
            1,
            $userCertificateService->getReadableByCertificate(self::ID_U_ADMIN, $certificate->getMD5(), 0, 10)
        );
        self::assertSame([], $userCertificateService->getReadableByCertificate(2, $certificate->getMD5(), 0, 10));
    }
}
