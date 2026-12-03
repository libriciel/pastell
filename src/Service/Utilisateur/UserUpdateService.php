<?php

declare(strict_types=1);

namespace Pastell\Service\Utilisateur;

use ConflictException;
use NotificationDigestSQL;
use Pastell\Utilities\Certificate;
use Pastell\Validator\UserValidator;
use Pastell\Service\Droit\DroitService;
use UnrecoverableException;
use UtilisateurSQL;
use JournalAction;
use JournalEventType;
use Pastell\Service\Journal\JournalEntryService;

final class UserUpdateService
{
    public function __construct(
        private readonly UtilisateurSQL $utilisateurSQL,
        private readonly UtilisateurRoleService $utilisateurRoleService,
        private readonly JournalEntryService $journalEntryService,
        private readonly UserValidator $userValidator,
        private readonly NotificationDigestSQL $notificationDigestSQL,
        private readonly UserPasswordService $userPasswordService,
        private readonly UserCertificateService $userCertificateService,
    ) {
    }

    /**
     * @throws ConflictException
     * @throws UnrecoverableException
     */
    public function update(
        int $userId,
        string $login,
        string $email,
        string $firstname,
        string $lastname,
        int $entityId = 0,
        ?string $password = null,
        ?string $certificateContent = null,
    ): int {
        $this->userValidator->validateExistingUser(
            $userId,
            $login,
            $email,
            $firstname,
            $lastname,
            $entityId,
            $password,
            $certificateContent
        );

        $oldInfo = $this->utilisateurSQL->getInfo($userId);

        if ($certificateContent !== null) {
            $this->userCertificateService->setCertificate($userId, new Certificate($certificateContent));
        }
        if ($password !== null) {
            $this->userPasswordService->setPassword($userId, $password);
        }
        $this->utilisateurSQL->validMailAuto($userId);
        $this->utilisateurSQL->setNomPrenom($userId, $lastname, $firstname);
        $this->utilisateurSQL->setEmail($userId, $email);
        $this->notificationDigestSQL->updateEmail($oldInfo['email'], $email);
        $this->utilisateurSQL->setLogin($userId, $login);
        $this->utilisateurSQL->setColBase($userId, $entityId);

        $roles = $this->utilisateurRoleService->getRole($userId);
        if (!$roles) {
            $this->utilisateurRoleService->addRole($userId, DroitService::AUCUN_DROIT, $entityId);
        }

        $newInfo = $this->utilisateurSQL->getInfo($userId);

        $infoToRetrieve = ['email', 'login', 'nom', 'prenom'];
        return $this->addToJournal($infoToRetrieve, $oldInfo, $newInfo, $entityId, $login, $userId);
    }

    /**
     * @throws UnrecoverableException
     */
    public function updateEmail(int $id_u, string $email): void
    {
        $user_info = $this->utilisateurSQL->getInfo($id_u);
        if (!$user_info) {
            throw new UnrecoverableException("L'utilisateur $id_u n'existe pas");
        }
        $this->utilisateurSQL->setEmail($id_u, $email);
        $this->notificationDigestSQL->updateEmail($user_info['email'], $email);
    }

    public function enable(int $userId): string
    {
        $info = $this->utilisateurSQL->getInfo($userId);
        $this->utilisateurSQL->enable($userId);
        $message = "L'utilisateur {$info['login']} a été activé";
        $this->journalEntryService->add(
            JournalEventType::USER_MODIFICATION,
            $info['id_e'],
            JournalEntryService::NO_ID_D,
            'activation',
            $message,
        );
        return $message;
    }

    public function disable(int $userId): string
    {
        $info = $this->utilisateurSQL->getInfo($userId);
        $this->utilisateurSQL->disable($userId);
        $message = "L'utilisateur {$info['login']} a été désactivé";
        $this->journalEntryService->add(
            JournalEventType::USER_MODIFICATION,
            $info['id_e'],
            JournalEntryService::NO_ID_D,
            'désactivation',
            $message,
        );
        return $message;
    }

    /**
     * @throws ConflictException
     * @throws UnrecoverableException
     */
    public function updateAPI(
        int $userId,
        string $login,
        string $firstname,
        string $lastname,
        int $entityId = 0,
        ?string $certificateContent = null,
    ): int {
        $this->userValidator->validateExistingUserAPI(
            $userId,
            $login,
            $firstname,
            $lastname,
            $entityId,
        );

        $oldInfo = $this->utilisateurSQL->getInfo($userId);

        if ($certificateContent !== null) {
            $this->userCertificateService->setCertificate($userId, new Certificate($certificateContent));
        }
        $this->utilisateurSQL->validMailAuto($userId);
        $this->utilisateurSQL->setNomPrenom($userId, $lastname, $firstname);
        $this->utilisateurSQL->setLogin($userId, $login);
        $this->utilisateurSQL->setColBase($userId, $entityId);

        if (!$this->utilisateurRoleService->getRole($userId)) {
            $this->utilisateurRoleService->addRole($userId, DroitService::AUCUN_DROIT, $entityId);
        }

        $newInfo = $this->utilisateurSQL->getInfo($userId);

        $infoToRetrieve = ['login', 'nom', 'prenom'];
        return $this->addToJournal($infoToRetrieve, $oldInfo, $newInfo, $entityId, $login, $userId);
    }

    /**
     * @param array $infoToRetrieve
     * @param mixed $oldInfo
     * @param mixed $newInfo
     * @param int $entityId
     * @param string $login
     * @param int $userId
     * @return int
     */
    public function addToJournal(
        array $infoToRetrieve,
        mixed $oldInfo,
        mixed $newInfo,
        int $entityId,
        string $login,
        int $userId
    ): int {
        $infoChanged = [];
        foreach ($infoToRetrieve as $key) {
            if ($oldInfo[$key] !== $newInfo[$key]) {
                $infoChanged[] = "$key : {$oldInfo[$key]} -> {$newInfo[$key]}";
            }
        }
        $info = implode('; ', $infoChanged);

        $this->journalEntryService->add(
            JournalEventType::USER_MODIFICATION,
            $entityId,
            JournalEntryService::NO_ID_D,
            JournalAction::MODIFIED->value,
            "Modification de l'utilisateur $login ($userId) : $info"
        );

        return $userId;
    }
}
