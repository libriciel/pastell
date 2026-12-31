<?php

use Pastell\Service\Annuaire\AnnuaireContactService;
use Pastell\Service\Annuaire\AnnuaireExportService;
use Pastell\Service\Annuaire\AnnuaireGroupeService;
use Pastell\Service\Annuaire\AnnuaireImportService;
use Pastell\Service\Annuaire\AnnuaireRoleService;
use Pastell\Service\Annuaire\AnnuaireSuggestionService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Utilisateur\RoleService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;

class MailSecControler extends PastellControler
{
    public const NB_MAIL_AFFICHE = 100;

    private const NB_CONTACTS_PREVIEW = 3;

    public function _beforeAction()
    {
        parent::_beforeAction();
        $id_e = $this->getPostOrGetInfo()->getInt('id_e');
        $this->setViewParameter('id_e', $id_e);
        $this->checkDroitFor($id_e, DroitService::DROIT_ENTITE, DroitType::LECTURE);
        $this->setNavigationInfo($id_e, 'MailSec/annuaire?');
        $this->setMenuGaucheSelect(MenuGaucheService::MAILSEC_ANNUAIRE);
        $this->setEntiteMenuGauche($id_e);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_CONNECTEUR, DroitType::LECTURE);
        $this->setDroitsDaemon($id_e);
    }

    private function getAnnuaireContactService(): AnnuaireContactService
    {
        return $this->getInstance(AnnuaireContactService::class);
    }

    private function getAnnuaireGroupeService(): AnnuaireGroupeService
    {
        return $this->getInstance(AnnuaireGroupeService::class);
    }

    private function getAnnuaireRoleService(): AnnuaireRoleService
    {
        return $this->getInstance(AnnuaireRoleService::class);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function annuaireAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g = $recuperateur->getInt('id_g');
        $offset = $recuperateur->getInt('offset');
        $search = $this->getStringParameter($recuperateur, 'search');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $annuaireContactService = $this->getAnnuaireContactService();
        $this->setDroitViewParameter($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $this->setInfoEntite($id_e);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('id_g', $id_g);
        $this->setViewParameter('search', get_hecho($search));
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('limit', self::NB_MAIL_AFFICHE);
        $this->setViewParameter(
            'listUtilisateur',
            $annuaireContactService->listContacts($id_e, $offset, self::NB_MAIL_AFFICHE, $search, $id_g)
        );
        $this->setViewParameter('nb_email', $annuaireContactService->countContacts($id_e, $search, $id_g));
        $this->setViewParameter('groupe_list', $this->getAnnuaireGroupeService()->listGroupes($id_e));

        $this->renderAddressBook('MailSecAnnuaire');
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function groupeListAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $annuaireGroupeService = $this->getAnnuaireGroupeService();
        $this->setDroitViewParameter($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $this->setInfoEntite($id_e);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('listGroupe', $this->withContactsInfo($annuaireGroupeService->listGroupes($id_e)));
        $this->setViewParameter(
            'groupe_herited',
            $this->withContactsInfo($annuaireGroupeService->listInheritedGroupes($id_e))
        );
        $this->setViewParameter('nb_contacts_preview', self::NB_CONTACTS_PREVIEW);

        $this->renderAddressBook('MailSecGroupeList');
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function groupeAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g = $recuperateur->getInt('id_g');
        $offset = $recuperateur->getInt('offset');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $annuaireGroupeService = $this->getAnnuaireGroupeService();
        try {
            $groupe_info = $annuaireGroupeService->findGroupeFromEntity($id_e, $id_g);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupeList?id_e=$id_e");
        }

        $this->setDroitViewParameter($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $this->setInfoEntite($id_e);
        $this->setViewParameter('infoGroupe', $groupe_info);
        $this->setViewParameter('listUtilisateur', $annuaireGroupeService->listGroupeContacts($id_g, $offset));
        $this->setViewParameter('nbUtilisateur', $annuaireGroupeService->countGroupeContacts($id_g));
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('id_g', $id_g);
        $this->setViewParameter('offset', $offset);

        $this->renderAddressBook('MailSecGroupe');
    }

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws LastErrorException
     */
    public function groupeRoleListAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $annuaireRoleService = $this->getAnnuaireRoleService();
        $this->setDroitViewParameter($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $this->setInfoEntite($id_e);
        $this->setViewParameter(
            'arbre',
            $this->getInstance(UtilisateurEntiteService::class)->getArbreFille(
                $this->getId_u(),
                DroitService::getDroitFor(DroitService::DROIT_ENTITE, DroitType::EDITION)
            )
        );
        $this->setViewParameter('listGroupe', $annuaireRoleService->listRolesWithUsers($id_e));
        $this->setViewParameter('groupe_herited', $annuaireRoleService->listInheritedRolesWithUsers($id_e));
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('allRole', $this->getInstance(RoleService::class)->getAllRole());

        $this->renderAddressBook('MailSecGroupeRoleList');
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function importAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);

        $this->setViewParameter('id_e', $id_e);
        $this->setInfoEntite($id_e);
        $this->setViewParameter('page_title', "Importer un carnet d'adresse");
        $this->setViewParameter('template_milieu', 'MailSecImporter');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doImportAction(): void
    {
        $id_e = $this->getPostInfo()->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);

        $fileUploader = new FileUploader();
        $file_path = $fileUploader->getFilePath('csv');
        if (!$file_path) {
            $this->setLastError('Impossible de lire le fichier');
            $this->redirect("MailSec/import?id_e=$id_e");
        }
        $finfo = new finfo();
        $mime_type = $finfo->file($file_path, FILEINFO_MIME_TYPE);
        if (!in_array($mime_type, ['text/plain', 'text/csv'], true)) {
            $this->setLastError('Le fichier doit être en CSV');
            $this->redirect("MailSec/import?id_e=$id_e");
        }

        $nb_import = $this->getInstance(AnnuaireImportService::class)->import($id_e, $file_path);

        $this->setLastMessage("$nb_import emails ont été importés");
        $this->redirect("MailSec/annuaire?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function exportAction()
    {
        $id_e = $this->getGetInfo()->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $csv_content = $this->getInstance(AnnuaireExportService::class)->export($id_e);

        $csvOutput = new CSVoutput();
        $csvOutput->displayHTTPHeader("pastell-annuaire-$id_e.csv");
        echo $csv_content;
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function detailAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_a = $recuperateur->getInt('id_a');
        $id_e = $recuperateur->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);
        $contact_info = $this->findContactOrRedirect($id_e, $id_a);

        $this->setDroitViewParameter($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $this->setInfoEntite($id_e);
        $this->setViewParameter('info', $contact_info);
        $this->setViewParameter('groupe_list', $this->getAnnuaireGroupeService()->listContactGroupes($id_a));

        $this->setViewParameter(
            'page_title',
            $this->getViewParameterByKey('infoEntite')['denomination']
            . " - Détail de l'adresse « {$contact_info['email']} »"
        );
        $this->setViewParameter('template_milieu', 'MailSecDetail');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function editAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_a = $recuperateur->getInt('id_a');
        $id_e = $recuperateur->getInt('id_e');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);
        $contact_info = $this->findContactOrRedirect($id_e, $id_a);

        $this->setInfoEntite($id_e);
        $this->setViewParameter('info', $contact_info);
        $this->setViewParameter(
            'groupe_list',
            $this->getAnnuaireGroupeService()->listGroupesWithContactMembership($id_e, $id_a)
        );

        $this->setViewParameter(
            'page_title',
            $this->getViewParameterByKey('infoEntite')['denomination']
            . " - Édition de l'adresse « {$contact_info['email']} »"
        );
        $this->setViewParameter('template_milieu', 'MailSecEdit');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doEditAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_a = $recuperateur->getInt('id_a');
        $id_e = $recuperateur->getInt('id_e');
        $description = $this->getStringParameter($recuperateur, 'description');
        $email = $this->getStringParameter($recuperateur, 'email');
        $id_g_list = $this->getIdListParameter($recuperateur, 'id_g');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);

        try {
            $this->getAnnuaireGroupeService()->editContactWithGroupes($id_e, $id_a, $description, $email, $id_g_list);
        } catch (BadRequestException | ConflictException | NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/edit?id_a=$id_a&id_e=$id_e");
        }

        $this->setLastMessage('Le contact a été modifié');
        $this->redirect("MailSec/detail?id_a=$id_a&id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function deleteAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_a_list = $this->getIdListParameter($recuperateur, 'id_a');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION);

        if (!$id_a_list) {
            $this->setLastError('Vous devez sélectionner au moins un email à supprimer');
            $this->redirect("MailSec/annuaire?id_e=$id_e");
        }

        try {
            $this->getAnnuaireContactService()->deleteList($id_e, $id_a_list);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/annuaire?id_e=$id_e");
        }

        $this->setLastMessage('Email(s) supprimé(s) de la liste de contacts');
        $this->redirect("MailSec/annuaire?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function addContactAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $description = $this->getStringParameter($recuperateur, 'description');
        $email = $this->getStringParameter($recuperateur, 'email');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        try {
            $this->getAnnuaireContactService()->create($id_e, $description, $email);
        } catch (BadRequestException | ConflictException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/annuaire?id_e=$id_e");
        }

        $contact_label = htmlentities("\"$description\"<$email>", ENT_QUOTES);
        $this->setLastMessage("$contact_label a été ajouté à la liste de contacts");
        $this->redirect("MailSec/annuaire?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function addContactToGroupeAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g = $recuperateur->getInt('id_g');
        $contact_label = $this->getStringParameter($recuperateur, 'name');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        try {
            $id_a = $this->getAnnuaireContactService()->findContactIdFromLabel($id_e, $contact_label);
            $this->getAnnuaireGroupeService()->addContactToGroupe($id_g, $id_a);
        } catch (NotFoundException | ConflictException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
        }

        $this->setLastMessage(htmlentities($contact_label, ENT_QUOTES) . ' a été ajouté à ce groupe');
        $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function addGroupeAction(): void
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $nom = $this->getStringParameter($recuperateur, 'nom');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        try {
            $this->getAnnuaireGroupeService()->createGroupe($id_e, $nom);
        } catch (BadRequestException | ConflictException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupeList?id_e=$id_e");
        }

        $this->setLastMessage("Le groupe « $nom » a été créé");
        $this->redirect("MailSec/groupeList?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function addGroupeRoleAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_e_owner = $recuperateur->getInt('id_e_owner');
        $role = $this->getStringParameter($recuperateur, 'role');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");
        $this->checkDroitFor($id_e_owner, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        if ($role === '') {
            $this->setLastError('Le rôle est obligatoire');
            $this->redirect("MailSec/groupeRoleList?id_e=$id_e_owner");
        }

        $nom = $this->getAnnuaireRoleService()->createRole($id_e_owner, $id_e, $role);

        $this->setLastMessage("Le groupe « $nom » a été créé");
        $this->redirect("MailSec/groupeRoleList?id_e=$id_e_owner");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function delContactFromGroupeAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g = $recuperateur->getInt('id_g');
        $id_a_list = $this->getIdListParameter($recuperateur, 'id_a');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        if (!$id_a_list) {
            $this->setLastError('Vous devez sélectionner au moins un contact à retirer');
            $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
        }

        try {
            $this->getAnnuaireGroupeService()->removeContactListFromGroupe($id_e, $id_g, $id_a_list);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
        }

        $this->setLastMessage('Email retiré du groupe');
        $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function delGroupeAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g_list = $this->getIdListParameter($recuperateur, 'id_g');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        if (!$id_g_list) {
            $this->redirect("MailSec/groupeList?id_e=$id_e");
        }

        try {
            $this->getAnnuaireGroupeService()->deleteGroupeList($id_e, $id_g_list);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupeList?id_e=$id_e");
        }

        $this->setLastMessage('Les groupes sélectionnés ont été supprimés');
        $this->redirect("MailSec/groupeList?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function getContactAjaxAction()
    {
        $recuperateur = $this->getPostOrGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $search = $this->getStringParameter($recuperateur, 'term');
        $mail_only = $recuperateur->get('mail-only') !== 'false';

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::LECTURE);

        $suggestion_list = $this->getInstance(AnnuaireSuggestionService::class)
            ->getSuggestions($id_e, $search, $mail_only);
        echo json_encode($suggestion_list);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function operationGroupeRoleAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_r_list = $recuperateur->get('id_r', []);
        $submit = $recuperateur->get('submit');

        if (!is_array($id_r_list)) {
            $id_r_list = [];
        }

        $annuaireRoleService = $this->getAnnuaireRoleService();
        foreach ($id_r_list as $id_r_value) {
            $id_r = (int)$id_r_value;
            try {
                $role_info = $annuaireRoleService->findRole($id_r);
            } catch (NotFoundException) {
                continue;
            }
            if (!$this->hasDroitFor((int)$role_info['id_e_owner'], DroitService::DROIT_ANNUAIRE, DroitType::EDITION)) {
                continue;
            }

            if ($submit === 'Supprimer') {
                $annuaireRoleService->deleteRole($id_r);
                $this->setLastMessage('Les groupes sélectionnés ont été supprimés');
            } elseif ($submit === 'Partager') {
                $annuaireRoleService->shareRole($id_r);
                $this->setLastMessage('Les groupes sélectionnés sont accessibles aux entités filles');
            } else {
                $annuaireRoleService->unshareRole($id_r);
                $this->setLastMessage('Les groupes sélectionnés ne sont plus accessibles aux entités filles');
            }
        }
        $this->redirect("MailSec/groupeRoleList?id_e=$id_e");
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function partageGroupeAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_g = $recuperateur->getInt('id_g');

        $this->checkDroitFor($id_e, DroitService::DROIT_ANNUAIRE, DroitType::EDITION, "MailSec/annuaire?id_e=$id_e");

        try {
            $is_shared = $this->getAnnuaireGroupeService()->toggleShare($id_e, $id_g);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/groupeList?id_e=$id_e");
        }

        if ($is_shared) {
            $this->setLastMessage('Le groupe est maintenant partagé');
        } else {
            $this->setLastMessage('Le partage du groupe a été supprimé');
        }
        $this->redirect("MailSec/groupe?id_e=$id_e&id_g=$id_g");
    }

    private function getStringParameter(Recuperateur $recuperateur, string $name): string
    {
        $value = $recuperateur->get($name, '');
        if (!is_string($value)) {
            return '';
        }
        return $value;
    }

    private function getIdListParameter(Recuperateur $recuperateur, string $name): array
    {
        $value_list = $recuperateur->get($name, []);
        if (!is_array($value_list)) {
            $value_list = [$value_list];
        }
        $id_list = [];
        foreach ($value_list as $value) {
            $id = (int)$value;
            if ($id) {
                $id_list[] = $id;
            }
        }
        return $id_list;
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function findContactOrRedirect(int $id_e, int $id_a): array
    {
        try {
            return $this->getAnnuaireContactService()->findContactFromEntity($id_e, $id_a);
        } catch (NotFoundException $e) {
            $this->setLastError($e->getMessage());
            $this->redirect("MailSec/annuaire?id_e=$id_e");
        }
    }

    private function setInfoEntite(int $id_e): void
    {
        $entite_info = ['denomination' => 'Annuaire global'];
        if ($id_e !== RootEntity::ID_E) {
            $entite_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);
        }
        $this->setViewParameter('infoEntite', $entite_info);
    }

    private function withContactsInfo(array $groupe_list): array
    {
        $contacts_by_groupe = $this->getAnnuaireGroupeService()->listFirstContactsByGroupe(
            array_column($groupe_list, 'id_g'),
            self::NB_CONTACTS_PREVIEW
        );
        foreach ($groupe_list as $i => $groupe_info) {
            $contact_list = $contacts_by_groupe[$groupe_info['id_g']] ?? [];
            $groupe_list[$i]['contactsInfo'] = $this->getContactsInfo($contact_list);
        }
        return $groupe_list;
    }

    private function getContactsInfo(array $contact_list): array
    {
        $nb_contacts = (int)($contact_list[0]['nb_contacts'] ?? 0);
        $first_contacts = array_slice($contact_list, 0, self::NB_CONTACTS_PREVIEW);
        $contacts_info = [
            'nb_contacts' => $nb_contacts,
            'contacts' => $this->convertContactsToString($first_contacts),
        ];
        if ($nb_contacts > self::NB_CONTACTS_PREVIEW) {
            $more_contacts = array_slice($contact_list, self::NB_CONTACTS_PREVIEW);
            $contacts_info['more_contacts'] = $this->convertContactsToString($more_contacts);
        }
        return $contacts_info;
    }

    private function convertContactsToString(array $contact_list): string
    {
        $annuaireContactService = $this->getAnnuaireContactService();
        $contact_label_list = [];
        foreach ($contact_list as $contact_info) {
            $contact_label_list[] = get_hecho($annuaireContactService->getContactLabel($contact_info));
        }
        return implode(',<br/>', $contact_label_list);
    }

    /**
     * @throws NotFoundException
     */
    private function renderAddressBook(string $template_milieu): void
    {
        $this->setViewParameter('page', "Carnet d'adresses");
        $this->setViewParameter(
            'page_title',
            $this->getViewParameterByKey('infoEntite')['denomination'] . " - Carnet d'adresses"
        );
        $this->setViewParameter('template_milieu', $template_milieu);
        $this->renderDefault();
    }
}
