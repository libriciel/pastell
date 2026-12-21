<?php

use Pastell\Helpers\ArrayHelper;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\FeatureToggle\CertificateAuthentication;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Notification\NotificationActionService;
use Pastell\Service\Notification\NotificationService;
use Pastell\Service\PasswordEntropy;
use Pastell\Service\Utilisateur\RoleDelegationService;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Utilisateur\UserCertificateService;
use Pastell\Service\Utilisateur\UserCreationService;
use Pastell\Service\Utilisateur\UserEmailChangeService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UserPasswordService;
use Pastell\Service\Utilisateur\UserTokenService;
use Pastell\Service\Utilisateur\UserUpdateService;
use Pastell\Service\Utilisateur\UtilisateurDeletionService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;
use Pastell\Service\Utilisateur\UtilisateurRoleService;
use Pastell\Utilities\Certificate;
use Pastell\ViewModel\DeleteConfirmation;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class UtilisateurControler extends PastellControler
{
    /**
     * @return UtilisateurNewEmailSQL
     * @deprecated 4.1.26 Use UserEmailChangeService instead
     */
    public function getUtilisateurNewEmailSQL()
    {
        return $this->getInstance(UtilisateurNewEmailSQL::class);
    }

    /**
     * @deprecated 4.1.26 no longer used, to be deleted in 6.0.0
     */
    public function getNotificationMail()
    {
        return $this->getInstance(NotificationMail::class);
    }

    public function getNotificationService(): NotificationService
    {
        return $this->getInstance(NotificationService::class);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $id_u = $this->getGetInfo()->getInt('id_u');
        $id_e = 0;
        if ($id_u) {
            $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);
            if (! $user_info) {
                $this->setLastError("L'utilisateur n'existe pas");
                $this->redirect('/');
            }
            $id_e = $user_info['id_e'];
            if ($this->getGetInfo()->get('source') !== 'moi') {
                $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);
            }
        } elseif ($this->getGetInfo()->get('id_e')) {
            $id_e = $this->getGetInfo()->get('id_e');
        }
        $this->setViewParameter('type_e_menu', '');
        $this->setViewParameter('id_e_menu', $id_e);
        $this->setViewParameter('id_e', $id_e);
        $this->setEntiteMenuGauche((int) $id_e);
        $this->setNavigationInfo((int) $id_e, 'Entite/utilisateur');
        $this->setMenuGaucheSelect(MenuGaucheService::ENTITE_UTILISATEUR);
        $this->setDroitViewParameter((int) $this->getViewParameterByKey('id_e'), DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function modifPasswordAction()
    {
        $authentificationConnecteur = $this->getConnecteurFactory()->getGlobalConnecteur('authentification');
        if ($authentificationConnecteur) {
            $this->setLastError(
                'Vous ne pouvez pas modifier votre mot de passe en dehors du CAS'
            );
            $this->redirect('/Utilisateur/moi');
        }
        $this->setViewParameter('pages_without_left_menu', true);

        $this->setViewParameter('page_title', 'Modification de votre mot de passe');
        $this->setViewParameter('template_milieu', 'UtilisateurModifPassword');
        $passwordEntropy = $this->getObjectInstancier()->getInstance(PasswordEntropy::class);
        $this->setViewParameter('password_min_entropy', $passwordEntropy->getEntropyForDisplay());
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function modifEmailAction()
    {
        $this->setViewParameter('utilisateur_info', $this->getInstance(UserInfoService::class)->getInfo((int)$this->getId_u()));
        if ($this->getViewParameterByKey('utilisateur_info')['id_e'] == RootEntity::ID_E) {
            $this->setLastError(
                "Les utilisateurs de l'entité racine ne peuvent pas utiliser cette procédure"
            );
            $this->redirect('/Utilisateur/moi');
        }
        $this->setViewParameter('page_title', 'Modification de votre email');
        $this->setViewParameter('template_milieu', 'UtilisateurModifEmail');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws TransportExceptionInterface
     */
    public function modifEmailControlerAction()
    {
        $recuperateur = $this->getPostInfo();
        $password = (string)$recuperateur->get('password');
        $email = (string)$recuperateur->get('email');

        try {
            $this->getInstance(UserEmailChangeService::class)
                ->requestChange((int)$this->getId_u(), $password, $email);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/Utilisateur/modifEmail');
        }

        $this->setLastMessage(
            'Un email a été envoyé à votre nouvelle adresse. Merci de le consulter pour la suite de la procédure.'
        );
        $this->redirect('/Utilisateur/moi');
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws TransportExceptionInterface
     */
    public function modifEmailConfirmAction()
    {
        $password = (string)$this->getGetInfo()->get('password');
        $is_confirmed = $this->getInstance(UserEmailChangeService::class)->confirmRequest($password);
        $this->setViewParameter('result', $is_confirmed);
        $this->setViewParameter('page_title', "Procédure de changement d'email");
        $this->setViewParameter('template_milieu', 'UtilisateurModifEmailConfirm');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    public function certificatAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $this->setViewParameter('verif_number', (string) $recuperateur->get('verif_number'));
        $this->setViewParameter('offset', $recuperateur->getInt('offset', 0));

        $this->setViewParameter('limit', 20);

        $this->setViewParameter(
            'count',
            $this->getInstance(UserCertificateService::class)->countByCertificate($this->getViewParameterByKey('verif_number'))
        );
        $readable_user_list = $this->getInstance(UserCertificateService::class)->getReadableByCertificate(
            (int)$this->getId_u(),
            $this->getViewParameterByKey('verif_number'),
            $this->getViewParameterByKey('offset'),
            $this->getViewParameterByKey('limit')
        );
        if (!$readable_user_list) {
            $this->redirect('/index.php');
        }
        $this->setViewParameter('liste', $readable_user_list);

        $certificate = new Certificate($readable_user_list[0]['certificat']);
        if (!$certificate->isValid()) {
            $this->redirect('/index.php');
        }
        $this->setViewParameter('certificat', $certificate);

        $this->setViewParameter('page_title', 'Certificat');
        $this->setViewParameter('template_milieu', 'UtilisateurCertificat');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function editionAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_u = $recuperateur->getInt('id_u');
        $id_e = $recuperateur->getInt('id_e');
        $is_api = $recuperateur->getInt('is_api') ?: false;
        $infoUtilisateur = [
            'login' => $this->getLastError()->getLastInput('login'),
            'nom' => $this->getLastError()->getLastInput('nom'),
            'prenom' => $this->getLastError()->getLastInput('prenom'),
            'email' => $this->getLastError()->getLastInput('email'),
            'certificat' => '',
            'id_e' => $id_e,
            'is_api' => $is_api,
        ];

        if ($id_u) {
            $infoUtilisateur = $this->getInstance(UserInfoService::class)->getInfo($id_u);
            if (!$infoUtilisateur) {
                $this->redirect();
            }
        }

        $this->setViewParameter('infoEntite', $this->getInstance(EntityInfoService::class)->getInfo((int)$infoUtilisateur['id_e']));
        $this->setViewParameter('certificat', new Certificate($infoUtilisateur['certificat']));
        $this->setViewParameter(
            'arbre',
            $this->getInstance(UtilisateurEntiteService::class)
                ->getArbreFilleWithRacine($this->getId_u(), DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION))
        );

        if ($id_u) {
            $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            $this->setViewParameter(
                'page_title',
                'Modification de ' . $infoUtilisateur['prenom'] . ' ' . $infoUtilisateur['nom']
            );
            $this->setViewParameter('new_user', false);
            $this->setViewParameter('is_api', $infoUtilisateur['is_api']);
        } else {
            $this->checkDroitFor($infoUtilisateur['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::CREATION);
            $this->setViewParameter('page_title', 'Nouvel utilisateur ');
            $this->setViewParameter('new_user', true);
            $this->setViewParameter('is_api', false);
        }
        $this->setViewParameter(
            'enable_certificate_authentication',
            $this->getObjectInstancier()->getInstance(CertificateAuthentication::class)->isEnabled()
        );
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('infoUtilisateur', $infoUtilisateur);
        $this->setViewParameter('template_milieu', 'UtilisateurEdition');
        $this->renderDefault();
    }

    /**
     * @throws JsonException
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function detailAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_u = $recuperateur->getInt('id_u');

        $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);
        if (!$user_info) {
            $this->setLastError("Utilisateur $id_u inconnu");
            $this->redirect('index.php');
        }

        $this->setViewParameter('id_current_u', $this->getId_u());
        $this->setViewParameter('certificat', new Certificate($user_info['certificat']));
        $this->setViewParameter('page_title', 'Utilisateur ' . $user_info['prenom'] . ' ' . $user_info['nom']);
        $this->setViewParameter(
            'tabEntite',
            $this->getInstance(UtilisateurEntiteService::class)
                ->getEntite($this->getId_u(), DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION))
        );

        if ((int) $id_u === $this->getId_u()) {
            $this->setViewParameter(
                'notification_list',
                $this->getInstance(NotificationActionService::class)->getSubscriptionsWithLabelsByUser($id_u)
            );
        }

        if ($this->hasDroitFor($user_info['id_e'], DroitService::DROIT_ROLE, DroitType::LECTURE)) {
            $this->setViewParameter('role_authorized', $this->apiGet('role'));
        } else {
            $this->setViewParameter('role_authorized', []);
        }

        if (!$this->hasDroitFor($user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::LECTURE)) {
            $this->setLastError(
                \sprintf(
                    "Vous n'avez pas les droits nécessaires (%s:%s) pour accéder à cette page",
                    $user_info['id_e'],
                    DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::LECTURE)
                )
            );
            $this->redirect();
        }
        $this->setDroitViewParameter((int) $user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        if (
            (int) $id_u === $this->getId_u()
            || ($this->hasDroitFor($user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION)
                && $user_info['is_api'])
        ) {
            $tokens = $this->getObjectInstancier()
                ->getInstance(UserTokenService::class)
                ->getTokens($id_u);
            $this->setViewParameter('tokens', $tokens);
        }

        if ($user_info['id_e']) {
            $this->setViewParameter('infoEntiteDeBase', $this->getInstance(EntityInfoService::class)->getInfo((int)$user_info['id_e']));
            $this->setViewParameter(
                'denominationEntiteDeBase',
                $this->getViewParameterByKey('infoEntiteDeBase')['denomination']
            );
        }
        $this->setViewParameter(
            'enable_certificate_authentication',
            $this->getObjectInstancier()->getInstance(CertificateAuthentication::class)->isEnabled()
        );
        $this->setViewParameter('info', $user_info);
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter('roleInfo', $this->getInstance(UtilisateurRoleService::class)->getRole((int) $id_u));
        $arbre = $this->getInstance(UtilisateurEntiteService::class)
            ->getArbreFilleWithRacine(
                $this->getId_u(),
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION)
            );
        $this->setViewParameter('arbre', $arbre);

        $role_entity_tree = $this->getInstance(UtilisateurEntiteService::class)
            ->getArbreFilleWithRacine(
                $this->getId_u(),
                DroitService::getDroitFor(DroitService::DROIT_UTILISATEUR, DroitType::EDITION)
            );
        $this->setViewParameter(
            'tree',
            \json_encode(ArrayHelper::buildTreeselectOptions($role_entity_tree), \JSON_THROW_ON_ERROR)
        );

        $this->setDroitViewParameter((int) $user_info['id_e'], DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        $this->setViewParameter('template_milieu', 'UtilisateurDetail');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     */
    public function moiAction()
    {
        $id_u = $this->getId_u();
        $user_info = $this->getInstance(UserInfoService::class)->getInfo((int)$id_u);
        $this->setViewParameter('certificat', new Certificate($user_info['certificat']));

        $this->setViewParameter('page_title', 'Espace utilisateur : ' . $user_info['prenom'] . ' ' . $user_info['nom']);

        $this->setViewParameter(
            'tabEntite',
            $this->getInstance(UtilisateurEntiteService::class)->getEntite($this->getId_u(), DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION))
        );

        $this->setViewParameter(
            'notification_list',
            $this->getInstance(NotificationActionService::class)->getSubscriptionsWithLabelsByUser((int)$id_u)
        );

        $this->setViewParameter('roleInfo', $this->getInstance(UtilisateurRoleService::class)->getRole((int) $id_u));

        if ($user_info['id_e']) {
            $infoEntiteDeBase = $this->getInstance(EntityInfoService::class)->getInfo((int)$user_info['id_e']);
            $this->setViewParameter('denominationEntiteDeBase', $infoEntiteDeBase['denomination']);
        }
        $this->setViewParameter('info', $user_info);
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter(
            'arbre',
            $this->getInstance(UtilisateurEntiteService::class)
                ->getArbreFilleWithRacine($this->getId_u(), DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::LECTURE))
        );

        $tokens = $this->getObjectInstancier()
            ->getInstance(UserTokenService::class)
            ->getTokens($this->getId_u());
        $this->setViewParameter('tokens', $tokens);
        $this->setViewParameter('template_milieu', 'UtilisateurMoi');
        $this->setViewParameter('pages_without_left_menu', true);
        $this->renderDefault();
    }


    /**
     * Prise en compte du paramètre $message dans l'affectation de l'erreur
     * Correction "lastError"
     * @param $id_e
     * @param $id_u
     * @param $message
     * @throws LastErrorException
     * @throws LastMessageException
     */
    private function redirectEdition($id_e, $id_u, $message)
    {
        $this->setLastError($message);
        $this->redirect("/Utilisateur/edition?id_e=$id_e&id_u=$id_u");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doEditionAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_u = $recuperateur->getInt('id_u');
        $login = $recuperateur->get('login');
        $email = $recuperateur->get('email');
        $firstname = $recuperateur->get('prenom');
        $lastname = $recuperateur->get('nom');
        $is_api = $recuperateur->get('api_user');
        $certficate = $this->getInstance(FileUploader::class)->getFileContent('certificat') ?: null;

        $user_info = $id_u ? $this->getInstance(UserInfoService::class)->getInfo($id_u) : null;
        if ($id_u && !$user_info) {
            $this->setLastError("Utilisateur $id_u inconnu");
            $this->redirect('index.php');
        }
        if ($id_u) {
            $this->checkDroitFor((int)$user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
            $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        } else {
            $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::CREATION);
        }
        try {
            if ($id_u) {
                if ($user_info['is_api']) {
                    $this->getInstance(UserUpdateService::class)->updateAPI(
                        $id_u,
                        $login,
                        $firstname,
                        $lastname,
                        $id_e,
                        $certficate,
                    );
                } else {
                    $this->getInstance(UserUpdateService::class)->update(
                        $id_u,
                        $login,
                        $email,
                        $firstname,
                        $lastname,
                        $id_e,
                        null,
                        $certficate
                    );
                }
            } elseif ($is_api) {
                $id_u = $this->getInstance(UserCreationService::class)->createAPI(
                    $login,
                    $id_e,
                    $firstname,
                    $lastname,
                );
            } else {
                $id_u = $this->getInstance(UserCreationService::class)->create(
                    $login,
                    $email,
                    $firstname,
                    $lastname,
                    $id_e,
                    null,
                    $certficate
                );
            }
        } catch (Exception $e) {
            $this->redirectEdition($id_e, $id_u, $e->getMessage());
        }

        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function ajoutRoleAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_u = $recuperateur->getInt('id_u');
        $role = (string)$recuperateur->get('role');
        $id_e = $recuperateur->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        if ($role === '') {
            $this->setLastError('Veuillez sélectionner un rôle');
            $this->redirect("/Utilisateur/detail?id_u=$id_u");
        }

        try {
            $is_delegated = $this->getInstance(RoleDelegationService::class)
                ->delegateRole((int)$this->getId_u(), $id_u, $role, $id_e);
        } catch (NotFoundException | ForbiddenException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Utilisateur/detail?id_u=$id_u");
        }
        if (!$is_delegated) {
            $this->setLastError("Ce droit a déjà été attribué à l'utilisateur");
            $this->redirect("/Utilisateur/detail?id_u=$id_u");
        }
        $role_info = $this->getInstance(RoleService::class)->getInfo($role);
        $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);

        $this->setLastMessage(
            sprintf(
                "Le rôle <i>%s</i> a été attribué à l'utilisateur <i>%s %s</i>",
                $role_info['libelle'] ?? $role,
                $user_info['prenom'],
                $user_info['nom']
            )
        );
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function supprimeRoleAction(): never
    {
        $recuperateur = $this->getPostInfo();
        $id_u = $recuperateur->getInt('id_u');
        $role = (string)$recuperateur->get('role');
        $id_e = $recuperateur->getInt('id_e', 0);

        $this->checkDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        if ($role === '') {
            $this->setLastError('Veuillez sélectionner un rôle');
            $this->redirect("/Utilisateur/detail?id_u=$id_u");
        }

        try {
            $this->getInstance(RoleDelegationService::class)->revokeRole($id_u, $role, $id_e);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("/Utilisateur/detail?id_u=$id_u");
        }
        $role_info = $this->getInstance(RoleService::class)->getInfo($role);
        $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);

        $this->setLastMessage(
            sprintf(
                "Le rôle <i>%s</i> a été retiré de l'utilisateur <i>%s %s</i>",
                $role_info['libelle'] ?? $role,
                $user_info['prenom'],
                $user_info['nom']
            )
        );
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    private function verifEditMesNotifications(int $id_u, int $id_e, ?string $type, string $source): void
    {
        if ($type === null) {
            $this->setLastError("Vous n'avez sélectionné aucun type de dossier");
            $this->redirectToPageUtilisateur($source, $id_u, $type);
        }

        $fluxDefinitionFiles = $this->getObjectInstancier()->getInstance(FluxDefinitionFiles::class);
        if (!$fluxDefinitionFiles->getInfo($type)) {
            $this->setLastError("Le type de dossier n'existe pas");
            $this->redirectToPageUtilisateur($source, $id_u, $type);
        }

        if ($this->hasDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::EDITION)) {
            return;
        }

        if (
            $this->getDroitService()->hasDroitFor($id_u, $id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE)
            &&
            $this->getDroitService()->hasDroitFor(
                $id_u,
                $id_e,
                $type,
                DroitType::LECTURE
            )
        ) {
            return;
        }

        $this->setLastError("Vous n'avez pas les droits nécessaires pour accéder à cette page");
        $this->redirectToPageUtilisateur($source, $id_u, $type);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function redirectToPageUtilisateur($source, $id_u, $type = null): void
    {
        if ($source === 'moi') {
            $this->redirect('/Utilisateur/moi');
        } else {
            $this->redirect("/Utilisateur/$source?id_u=$id_u&type=$type");
        }
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function notificationAjoutAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_u = $recuperateur->getInt('id_u');
        $source = $recuperateur->get('source', 'moi');
        $id_e = $recuperateur->getInt('id_e');
        $type = $recuperateur->get('type', null);
        $daily_digest = $recuperateur->getInt('daily_digest');

        if ($id_u !== $this->getId_u()) {
            $this->setLastError("Vous ne pouvez pas ajouter de notifications à un autre utilisateur");
            $this->redirectToPageUtilisateur($source, $id_u, $type);
        }
        $this->verifEditMesNotifications($id_u, $id_e, $type, $source);
        $this->getNotificationService()->subscribe($id_u, $id_e, $type, NotificationSubscription::ALL_ACTION, (bool) $daily_digest);
        $this->redirect("/Utilisateur/notification?id_u=$id_u&id_e=$id_e&type=$type&source=$source");
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function notificationAction(): void
    {
        $recuperateur = $this->getPostInfo();

        $id_u = $recuperateur->getInt('id_u');
        $id_e = $recuperateur->getInt('id_e');
        $type = $recuperateur->get('type');
        $source = $recuperateur->get('source', 'moi');

        if ($id_u !== $this->getId_u()) {
            $this->setLastError("Vous ne pouvez pas modifer les notifications d'un autre utilisateur");
            $this->redirectToPageUtilisateur($source, $id_u, $type);
        }
        $this->verifEditMesNotifications($id_u, $id_e, $type, $source);

        $this->setViewParameter('pages_without_left_menu', $source === 'moi');
        $this->setViewParameter('id_u', $id_u);
        $cancel_url = $source === 'moi' ? '/Utilisateur/moi' : "/Utilisateur/detail?id_u=$id_u&id_e=$id_e";
        $this->setViewParameter('cancel_url', $cancel_url);

        $utilisateur_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);

        $this->setViewParameter('has_daily_digest', $this->getNotificationService()->hasDailyDigest($id_u, $id_e, $type));

        $titreSelectAction = $type ? 'Paramètre des notifications des documents de type ' . $type :
            "La sélection des actions n'est pas possible car aucun type de dossier n'est spécifié";

        $this->setViewParameter('titreSelectAction', $titreSelectAction);
        $this->setViewParameter(
            'action_list',
            $this->getInstance(NotificationActionService::class)
                ->getActionListWithSubscriptionState($id_u, $id_e, $type)
        );
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('source', $source);
        $this->setViewParameter(
            'page_title',
            get_hecho($utilisateur_info['login']) . ' - abonnement aux actions des documents '
        );
        $this->setViewParameter('template_milieu', 'UtilisateurNotification');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function notificationSuppressionAction()
    {
        $recuperateur = $this->getPostInfo();
        $source = $recuperateur->get('source', 'moi');
        $id_n = $recuperateur->getInt('id_n');

        $infoNotification = $this->getNotificationService()->getSubscription($id_n);
        if (!$infoNotification) {
            $this->setLastError("La notification n'existe pas");
            $this->redirectToPageUtilisateur($source, $this->getId_u());
        }
        $id_u = $infoNotification->id_u;
        $id_e = $infoNotification->id_e;
        $type = $infoNotification->type;

        if ($id_u !== $this->getId_u()) {
            $this->setLastError("Vous ne pouvez pas supprimer les notifications d'un autre utilisateur");
            $this->redirectToPageUtilisateur($source, $this->getId_u());
        }
        $this->verifEditMesNotifications($id_u, $id_e, $type, $source);

        $this->getNotificationService()->unsubscribeAll($id_u, $id_e, $type);
        $this->setLastMessage('La notification a été supprimée');
        $this->redirectToPageUtilisateur($source, $id_u, $type);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doNotificationEditAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_u = $recuperateur->getInt('id_u');
        $id_e = $recuperateur->getInt('id_e');
        $type = $recuperateur->get('type');
        $daily_digest = $recuperateur->get('has_daily_digest');
        $source = $recuperateur->get('source', 'moi');

        if ($id_u !== $this->getId_u()) {
            $this->setLastError("Vous ne pouvez pas modifer les notifications d'un autre utilisateur");
            $this->redirectToPageUtilisateur($source, $id_u, $type);
        }
        $this->verifEditMesNotifications($id_u, $id_e, $type, $source);

        $this->getInstance(NotificationActionService::class)
            ->updateSubscriptions($id_u, $id_e, $type, $recuperateur->getAll(), (bool)$daily_digest);

        $this->setLastMessage('Les notifications ont été modifiées');
        $this->redirectToPageUtilisateur($source, $id_u, $type);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @deprecated 4.0.0
     */
    public function notificationToogleDailyDigestAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_n = $recuperateur->getInt('id_n');
        $source = $this->getGetInfo()->get('source', 'moi');
        $infoNotification = $this->getNotificationService()->getSubscription($id_n);
        if (!$infoNotification) {
            $this->setLastError("La notification n'existe pas");
            $this->redirectToPageUtilisateur($source, $this->getId_u());
        }
        $id_u = $infoNotification->id_u;
        $id_e = $infoNotification->id_e;
        $type = $infoNotification->type;

        if ($id_u !== $this->getId_u()) {
            $this->setLastError("Vous ne pouvez pas modifer les notifications d'un autre utilisateur");
            $this->redirectToPageUtilisateur($source, $this->getId_u());
        }
        $this->verifEditMesNotifications($id_u, $id_e, $type, $source);
        $this->getNotificationService()->toggleDailyDigest($id_u, $id_e, $type);
        $this->setLastMessage('La notification a été modifié');
        $this->redirectToPageUtilisateur($source, $id_u, $type);
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function getCertificatAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $verif_number = (string) $recuperateur->get('verif_number');

        $liste = $this->getInstance(UserCertificateService::class)->getAllByCertificate($verif_number, 0, 1);

        if (count($liste) < 1) {
            header('Location: index.php');
            exit;
        }
        $this->checkDroitFor($liste[0]['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::LECTURE);


        $certificat = new Certificate($liste[0]['certificat']);


        header('Content-type: text/plain');
        header('Content-disposition: attachment; filename=' . $verif_number . '.pem');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0,pre-check=0');
        header('Pragma: public');

        echo $certificat->getContent();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doModifPasswordAction()
    {
        $recuperateur = $this->getPostInfo();

        $oldpassword = $recuperateur->get('old_password');
        $password = $recuperateur->get('password');
        $password2 = $recuperateur->get('password2');
        if ($password != $password2) {
            $this->setLastError('Les mots de passe ne correspondent pas');
            $this->redirect('Utilisateur/modifPassword');
        }


        try {
            $this->getInstance(UserPasswordService::class)
                ->changePassword((int)$this->getId_u(), (string)$oldpassword, (string)$password);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('Utilisateur/modifPassword');
        }

        $this->setLastMessage('Votre mot de passe a été modifié');
        $this->redirect('/Utilisateur/moi');
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function supprimerCertificatAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $id_u = $recuperateur->getInt('id_u');

        $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);

        $this->checkDroitFor($user_info['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);

        $this->getInstance(UserCertificateService::class)->removeCertificate($id_u);

        $this->redirect("/Utilisateur/edition?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function suppressionAction(): void
    {
        $id_u = $this->getPostOrGetInfo()->getInt('id_u');
        $this->checkSelfSuppression($id_u);
        $userInfo = $this->getInstance(UserInfoService::class)->getInfo($id_u);
        $this->checkDroitFor($userInfo['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        $this->renderDeleteConfirmation(
            "Suppression de l'utilisateur {$userInfo['prenom']} {$userInfo['nom']}",
            new DeleteConfirmation(
                'Utilisateur/doSuppression',
                "Utilisateur/detail?id_u=$id_u",
                [$userInfo],
                ['Prénom' => 'prenom', 'Nom' => 'nom', 'Login' => 'login', 'Email' => 'email'],
                ['id_u' => $id_u],
            )
        );
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doSuppressionAction(): void
    {
        $id_u = $this->getPostInfo()->getInt('id_u');
        $this->checkSelfSuppression($id_u);
        $userInfo = $this->getInstance(UserInfoService::class)->getInfo($id_u);
        $this->checkDroitFor($userInfo['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        $this->getObjectInstancier()->getInstance(UtilisateurDeletionService::class)->delete($id_u);
        $this->setLastMessage("L'utilisateur $id_u a été supprimé");
        $this->redirect("/Entite/utilisateur?id_e={$userInfo['id_e']}");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function checkSelfSuppression(int $id_u): void
    {
        if ($id_u !== (int)$this->getId_u()) {
            return;
        }
        $this->setLastError('Impossible de vous supprimer vous-même');
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function enableAction(): void
    {
        $id_u = $this->getPostInfo()->get('id_u');
        $userInfo = $this->getInstance(UserInfoService::class)->getInfo((int)$id_u);
        $this->checkDroitFor($userInfo['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        $message = $this->getObjectInstancier()->getInstance(UserUpdateService::class)->enable((int) $id_u);
        $this->setLastMessage($message);
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function disableAction(): void
    {
        $id_u = $this->getPostInfo()->get('id_u');
        $userInfo = $this->getInstance(UserInfoService::class)->getInfo((int)$id_u);
        $this->checkDroitFor($userInfo['id_e'], DroitService::DROIT_UTILISATEUR, DroitType::EDITION);
        $this->checkSelfDisable($id_u);
        $message = $this->getObjectInstancier()->getInstance(UserUpdateService::class)->disable((int) $id_u);
        $this->setLastMessage($message);
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function checkSelfDisable(int $id_u): void
    {
        if ($id_u !== (int)$this->getId_u()) {
            return;
        }
        $this->setLastError('Impossible de vous désactiver vous-même');
        $this->redirect("/Utilisateur/detail?id_u=$id_u");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function addTokenAction(): void
    {
        $recupGet = $this->getGetInfo();
        $id_u = $recupGet->get('id_u');
        $source = $recupGet->get('source') ?: 'moi';
        $this->verifDroitApi($id_u ?: $this->getId_u());
        $this->setViewParameter('pages_without_left_menu', true);
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter('source', $source);
        $this->setViewParameter('page_title', 'Ajouter un jeton d\'authentification');
        $this->setViewParameter('template_milieu', 'UtilisateurToken');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doAddTokenAction(): void
    {

        $recuperateur = $this->getPostInfo();
        $recupGet = $this->getGetInfo();
        $id_u = $recupGet->get('id_u') ?: $this->getId_u();
        $source = $recupGet->get('source') ?: 'moi';
        $this->verifDroitApi($id_u);
        $name = $recuperateur->get('name') ?: null;
        $expiration = $recuperateur->get('expiration') ?: null;
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        try {
            $userTokenService->validateToken($name, $expiration);
        } catch (UnrecoverableException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/Utilisateur/addToken?' . http_build_query(['id_u' => $id_u, 'source' => $source]));
        }
        $token = $userTokenService->createToken($id_u, $name, $expiration);

        $message = <<<EOT
La valeur de votre jeton est <strong>$token</strong><br />
Assurez-vous de la sauvegarder, elle ne sera plus affichée.
EOT;

        $this->setLastMessage($message);
        $this->redirectAPIToken($source, $id_u);
    }


    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function deleteTokenAction(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $recuperateur = $this->getPostInfo();
        $id = $recuperateur->get('id');
        $recupGet = $this->getGetInfo();
        $id_u = $userTokenService->getUser($id);
        $source = $recupGet->get('source') ?: 'moi';
        $this->verifDroitApi($id_u);

        $userTokenService->deleteToken($id);
        $this->setLastMessage('Le jeton a été supprimé');
        $this->redirectAPIToken($source, $id_u);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function renewTokenAction(): void
    {
        $userTokenService = $this->getObjectInstancier()->getInstance(UserTokenService::class);
        $recuperateur = $this->getPostInfo();
        $id = $recuperateur->get('id');
        $recupGet = $this->getGetInfo();
        $id_u = $userTokenService->getUser($id);
        $source = $recupGet->get('source') ?: 'moi';
        $this->verifDroitApi($id_u);

        $token = $userTokenService->renewToken($id);
        $message = <<<EOT
Le jeton a été renouvelé. Sa valeur est <strong>$token</strong><br />
Assurez-vous de la sauvegarder, elle ne sera plus affichée.
EOT;
        $this->setLastMessage($message);
        $this->redirectAPIToken($source, $id_u);
    }


    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    private function verifDroitApi(int $id_u): void
    {
        $user_info = $this->getInstance(UserInfoService::class)->getInfo($id_u);
        $id_e = $user_info['id_e'];
        $is_api = $user_info['is_api'];
        if (
            $id_u !== $this->getId_u() &&
            !($is_api &&
                $this->hasDroitFor($id_e, DroitService::DROIT_UTILISATEUR, DroitType::EDITION))
        ) {
            if (!$is_api && $id_u !== $this->getId_u()) {
                $message = 'Action impossible';
            } else {
                $message = "Vous n'avez pas les droits nécessaires pour éxecuter cette action";
            }
            $this->setLastError($message);
            $this->redirect();
        }
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function redirectAPIToken(string $source, int $id_u)
    {
        if ($source === 'detail') {
            $this->redirect('/Utilisateur/detail?id_u=' . $id_u);
        } else {
            $this->redirect('/Utilisateur/moi');
        }
    }
}
