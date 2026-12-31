<?php

use Pastell\Service\Utilisateur\AdminUserService;

/**
 * @deprecated 4.1.27 Use AdminUserService instead
 */
class AdminControler extends Controler
{
    /**
     * @deprecated 4.1.27 Use AdminUserService::create() instead
     */
    public function createAdmin(string $login, string $password, string $email): bool
    {
        try {
            $this->getInstance(AdminUserService::class)->create($login, $email, $password);
        } catch (Exception $exception) {
            $this->setLastError($exception->getMessage());
            return false;
        }
        return true;
    }

    /**
     * @deprecated 4.1.27 Use AdminUserService::refreshAdminRole() instead
     */
    public function fixDroit()
    {
        $this->getInstance(AdminUserService::class)->refreshAdminRole();
    }

    /**
     * @deprecated 4.1.27 Use AdminUserService::createOrUpdate() instead
     * @throws UnrecoverableException
     */
    public function createOrUpdateAdmin(string $login, string $email): void
    {
        $this->getInstance(AdminUserService::class)->createOrUpdate($login, $email);
    }
}
