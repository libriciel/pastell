<?php

declare(strict_types=1);

namespace Pastell\Tests\Service\Utilisateur;

use Pastell\Service\Utilisateur\UserTokenService;
use PastellTestCase;
use UnrecoverableException;
use UserTokenSQL;

final class UserTokenServiceTest extends PastellTestCase
{
    public function testTokenStoredHashed(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $token = $userTokenService->createToken(self::ID_U_ADMIN, 'token-test');

        $userTokenSQL = $this->getObjectInstancier()->getInstance(UserTokenSQL::class);
        self::assertNotNull($userTokenSQL->getInfoByToken(\hash('sha256', $token)));
        self::assertNull($userTokenSQL->getInfoByToken($token));
    }

    public function testRenewTokenStoredHashed(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $old_token = $userTokenService->createToken(self::ID_U_ADMIN, 'token-test');
        $token_id = (int) $userTokenService->getTokenInfo($old_token)['id'];

        $new_token = $userTokenService->renewToken($token_id);

        self::assertNull($userTokenService->getTokenInfo($old_token));
        self::assertSame(\hash('sha256', $new_token), $userTokenService->getTokenInfo($new_token)['token']);
    }

    /**
     * @throws UnrecoverableException
     */
    public function testValidateToken(): void
    {
        $this->expectNotToPerformAssertions();
        $this->getObjectInstancier()->getInstance(UserTokenService::class)
            ->validateToken('token', \date('Y-m-d', \strtotime('+1 day')));
    }

    public function testValidateTokenWithoutName(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage('Le nom du token est obligatoire');
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->validateToken(null, null);
    }

    public function testValidateTokenWrongDate(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("La date d'expiration est fausse, format attendu : 2020-03-31");
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->validateToken('token', '2024');
    }

    public function testValidateTokenToday(): void
    {
        $this->expectException(UnrecoverableException::class);
        $this->expectExceptionMessage("La date d'expiration est antérieure à la date d'aujourd'hui");
        $this->getObjectInstancier()->getInstance(UserTokenService::class)->validateToken('token', \date('Y-m-d'));
    }
}
