<?php

declare(strict_types=1);

use Pastell\Service\LoginAttemptLimit;
use Pastell\Service\Utilisateur\ExternalAuthenticationService;
use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UserTokenService;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;

class ApiAuthentication
{
    private const DEFAULT_RATE_LIMITER_VARIABLE = 'REMOTE_ADDR';
    private array $server = [];
    private array $request = [];

    public function __construct(
        private readonly ExternalAuthenticationService $externalAuthenticationService,
        private readonly UserCertificateService $userCertificateService,
        private readonly LoginAttemptLimit $loginAttemptLimit,
        private readonly UserInfoService $userInfoService,
        private readonly UserTokenService $userTokenService,
        private readonly UserPasswordService $userPasswordService,
        private readonly string $rateLimiterVariable,
    ) {
    }

    public function setServerInfo(array $server): void
    {
        $this->server = $server;
    }

    public function setRequestInfo(array $request): void
    {
        $this->request = $request;
    }

    /**
     * @throws UnauthorizedException
     * @throws RateLimitExceededException
     */
    public function getUtilisateurId(): int
    {
        try {
            $id_u = $this->getUtilisateurIdThrow();
        } catch (RateLimitExceededException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new UnauthorizedException($e->getMessage());
        }
        return $id_u;
    }

    /**
     * @throws UnauthorizedException
     * @throws RateLimitExceededException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function getUtilisateurIdThrow(): int
    {
        $recuperateur = new Recuperateur($this->request);
        $auth = $recuperateur->get('auth');

        $id_u = null;
        if ($auth === 'cas') {
            $id_u = $this->authenticateByExternalSystem();
        }
        if ($id_u === null) {
            $id_u = $this->userCertificateService->getIdFromClientCertificate();
        }
        if ($id_u === null) {
            if (!empty($this->server['HTTP_AUTHORIZATION']) && $this->isBearer($this->server['HTTP_AUTHORIZATION'])) {
                $id_u = $this->authenticateByToken();
            } elseif (!empty($this->server['PHP_AUTH_USER'])) {
                $id_u = $this->authenticateByPassword();
            }
        }

        if ($id_u === null) {
            throw new UnauthorizedException('Accès interdit');
        }
        if (!$this->userInfoService->isEnabled($id_u)) {
            throw new UnauthorizedException('Votre compte a été désactivé');
        }
        return $id_u;
    }

    /**
     * @throws UnauthorizedException
     * @throws UnrecoverableException
     * @throws Exception
     */
    private function authenticateByExternalSystem(): ?int
    {
        $authenticationConnecteur = $this->externalAuthenticationService->getAuthenticationConnecteur();
        if ($authenticationConnecteur === null) {
            return null;
        }
        return $this->externalAuthenticationService->authenticate($authenticationConnecteur, false);
    }

    /**
     * @throws RateLimitExceededException
     */
    private function authenticateByToken(): ?int
    {
        $this->checkRateLimit();
        $authorizationHeader = $this->server['HTTP_AUTHORIZATION'];
        $token = substr($authorizationHeader, 7);
        $user = $this->userTokenService->getUserFromToken($token);
        if ($user !== null && !$user['is_expired']) {
            $this->resetRateLimit();
            return $user['id_u'];
        }
        $this->attemptFailed();
        return null;
    }

    /**
     * @throws RateLimitExceededException
     */
    private function authenticateByPassword(): ?int
    {
        $this->checkRateLimit();
        $userId = $this->userInfoService->getIdFromLogin((string)$this->server['PHP_AUTH_USER']);
        $password = $this->server['PHP_AUTH_PW'] ?? '';
        if ($userId !== null && $this->userPasswordService->verifyPassword($userId, $password)) {
            $this->resetRateLimit();
        } else {
            $userId = null;
        }
        if ($userId !== null && !$this->userCertificateService->isLoginAllowed($userId)) {
            $userId = null;
        }

        if ($userId === null) {
            $this->attemptFailed();
        }
        return $userId;
    }

    private function isBearer(string $authorizationHeader): bool
    {
        return \str_starts_with($authorizationHeader, 'Bearer ');
    }

    private function getRateLimiterVariable(): ?string
    {
        if (
            isset($this->server[$this->rateLimiterVariable])
            && $this->server[$this->rateLimiterVariable] !== ''
        ) {
            return $this->rateLimiterVariable;
        }
        if (
            isset($this->server[self::DEFAULT_RATE_LIMITER_VARIABLE])
            && $this->server[self::DEFAULT_RATE_LIMITER_VARIABLE] !== ''
        ) {
            return self::DEFAULT_RATE_LIMITER_VARIABLE;
        }
        return null;
    }

    /**
     * @throws RateLimitExceededException
     */
    private function checkRateLimit(): void
    {
        $rateLimiterVariable = $this->getRateLimiterVariable();
        if ($rateLimiterVariable === null) {
            return;
        }

        $rateLimit = $this->loginAttemptLimit->getRateLimit($this->server[$rateLimiterVariable]);
        if ($rateLimit->getRemainingTokens() <= 0) {
            throw new RateLimitExceededException($rateLimit);
        }
    }

    private function attemptFailed(): void
    {
        $rateLimiterVariable = $this->getRateLimiterVariable();
        if ($rateLimiterVariable === null) {
            return;
        }
        $this->loginAttemptLimit->consumeLoginAttempt($this->server[$rateLimiterVariable]);
    }

    private function resetRateLimit(): void
    {
        $rateLimiterVariable = $this->getRateLimiterVariable();
        if ($rateLimiterVariable === null) {
            return;
        }
        $this->loginAttemptLimit->resetLoginAttempt($this->server[$rateLimiterVariable]);
    }
}
