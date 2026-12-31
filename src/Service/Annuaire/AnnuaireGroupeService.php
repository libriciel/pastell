<?php

declare(strict_types=1);

namespace Pastell\Service\Annuaire;

use AnnuaireGroupeSQL;
use BadRequestException;
use ConflictException;
use NotFoundException;
use Pastell\Service\Entite\EntityHierarchyService;

final class AnnuaireGroupeService
{
    public function __construct(
        private readonly AnnuaireGroupeSQL $annuaireGroupeSQL,
        private readonly AnnuaireContactService $annuaireContactService,
        private readonly EntityHierarchyService $entityHierarchyService,
    ) {
    }

    /**
     * @throws NotFoundException
     */
    public function findGroupe(int $id_g): array
    {
        $info = $this->annuaireGroupeSQL->getInfoById($id_g);
        if (!$info) {
            throw new NotFoundException("Le groupe id_g=$id_g n'existe pas");
        }
        return $info;
    }

    /**
     * @throws NotFoundException
     */
    public function findGroupeFromEntity(int $id_e, int $id_g): array
    {
        $groupe_info = $this->annuaireGroupeSQL->getInfo($id_e, $id_g);
        if (!$groupe_info) {
            throw new NotFoundException("Le groupe id_g=$id_g n'existe pas");
        }
        return $groupe_info;
    }

    public function listGroupes(int $id_e): array
    {
        return $this->annuaireGroupeSQL->getGroupe($id_e);
    }

    public function listInheritedGroupes(int $id_e, string $search = ''): array
    {
        return $this->annuaireGroupeSQL->getGroupeHerite(
            $this->entityHierarchyService->getAncestorIds($id_e),
            $search
        );
    }

    public function listContactGroupes(int $id_a): array
    {
        return $this->annuaireGroupeSQL->getGroupeFromUtilisateur($id_a);
    }

    public function listGroupesWithContactMembership(int $id_e, int $id_a): array
    {
        return $this->annuaireGroupeSQL->getGroupeWithHasUtilisateur($id_e, $id_a);
    }

    public function listGroupeContacts(int $id_g, int $offset = 0): array
    {
        return $this->annuaireGroupeSQL->getUtilisateur($id_g, $offset);
    }

    public function listFirstContactsByGroupe(array $id_g_list, int $nb_preview): array
    {
        $limit = $nb_preview + AnnuaireGroupeSQL::NB_MAX;
        $contacts_by_groupe = [];
        foreach ($this->annuaireGroupeSQL->getFirstContacts($id_g_list, $limit) as $contact_info) {
            $contacts_by_groupe[$contact_info['id_g']][] = $contact_info;
        }
        return $contacts_by_groupe;
    }

    public function countGroupeContacts(int $id_g): int
    {
        return $this->annuaireGroupeSQL->getNbUtilisateur($id_g);
    }

    public function searchGroupeLabels(int $id_e, string $search): array
    {
        $label_list = [];
        foreach ($this->annuaireGroupeSQL->getListGroupe($id_e, $search) as $groupe_info) {
            $label_list[] = 'groupe: "' . $groupe_info['nom'] . '"';
        }
        return $label_list;
    }

    public function searchInheritedGroupeLabels(int $id_e, string $search): array
    {
        $label_list = [];
        foreach ($this->listInheritedGroupes($id_e, $search) as $groupe_info) {
            $label_list[] = $this->getInheritedGroupLabel($groupe_info);
        }
        return $label_list;
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function createGroupe(int $id_e, string $nom): array
    {
        if ($nom === '') {
            throw new BadRequestException('Le nom du groupe est obligatoire');
        }
        if ($this->annuaireGroupeSQL->getFromNom($id_e, $nom)) {
            throw new ConflictException("Un groupe \"$nom\" existe déjà");
        }
        $id_g = $this->annuaireGroupeSQL->add($id_e, $nom);
        return $this->annuaireGroupeSQL->getInfo($id_e, $id_g);
    }

    /**
     * @throws NotFoundException
     * @throws ConflictException
     */
    public function addContactToGroupe(int $id_g, int $id_a): void
    {
        $groupe_info = $this->findGroupe($id_g);
        $this->annuaireContactService->findContactFromEntity((int)$groupe_info['id_e'], $id_a);

        if ($this->annuaireGroupeSQL->isInGroupe($id_g, $id_a)) {
            throw new ConflictException("Le contact id_a=$id_a est déjà dans le groupe id_g=$id_g");
        }

        $this->annuaireGroupeSQL->addToGroupe($id_g, $id_a);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function editContactWithGroupes(
        int $id_e,
        int $id_a,
        string $description,
        string $email,
        array $id_g_list
    ): void {
        $this->annuaireContactService->findContactFromEntity($id_e, $id_a);
        $this->checkGroupesFromEntity($id_e, $id_g_list);

        $this->annuaireContactService->edit($id_a, $description, $email);
        $this->annuaireGroupeSQL->deleteFromAllGroupes($id_a);
        foreach ($id_g_list as $id_g) {
            $this->annuaireGroupeSQL->addToGroupe($id_g, $id_a);
        }
    }

    /**
     * @throws NotFoundException
     */
    public function removeContactFromGroupe(int $id_g, int $id_a): void
    {
        $this->findGroupe($id_g);

        if (!$this->annuaireGroupeSQL->isInGroupe($id_g, $id_a)) {
            throw new NotFoundException("Le contact id_a=$id_a n'est pas dans le groupe id_g=$id_g");
        }

        $this->annuaireGroupeSQL->deleteFromGroupe($id_g, [$id_a]);
    }

    /**
     * @throws NotFoundException
     */
    public function removeContactListFromGroupe(int $id_e, int $id_g, array $id_a_list): int
    {
        $this->findGroupeFromEntity($id_e, $id_g);
        $nb_removed = 0;
        foreach ($id_a_list as $id_a) {
            try {
                $this->removeContactFromGroupe($id_g, $id_a);
                $nb_removed++;
            } catch (NotFoundException) {
                continue;
            }
        }
        if ($nb_removed === 0) {
            throw new NotFoundException("Les contacts sélectionnés ne sont pas dans le groupe id_g=$id_g");
        }
        return $nb_removed;
    }

    /**
     * @throws NotFoundException
     */
    public function toggleShare(int $id_e, int $id_g): bool
    {
        $this->findGroupeFromEntity($id_e, $id_g);
        $this->annuaireGroupeSQL->tooglePartage($id_g);
        return (bool)$this->findGroupeFromEntity($id_e, $id_g)['partage'];
    }

    /**
     * @throws NotFoundException
     */
    public function deleteGroupe(int $id_e, int $id_g): void
    {
        $this->findGroupeFromEntity($id_e, $id_g);
        $this->annuaireGroupeSQL->delete($id_e, $id_g);
    }

    /**
     * @throws NotFoundException
     */
    public function deleteGroupeList(int $id_e, array $id_g_list): int
    {
        $nb_deleted = 0;
        foreach ($id_g_list as $id_g) {
            try {
                $this->deleteGroupe($id_e, $id_g);
                $nb_deleted++;
            } catch (NotFoundException) {
                continue;
            }
        }
        if ($nb_deleted === 0) {
            throw new NotFoundException("Les groupes sélectionnés n'existent pas dans l'entité id_e=$id_e");
        }
        return $nb_deleted;
    }

    public function getInheritedGroupLabel(array $groupe_info): string
    {
        if ($groupe_info['denomination']) {
            $prefix = 'groupe hérité de ' . $groupe_info['denomination'];
        } else {
            $prefix = 'groupe global';
        }
        return $prefix . ': "' . $groupe_info['nom'] . '"';
    }

    public function findInheritedGroupId(array $ancestor_ids, string $label): ?int
    {
        foreach ($this->annuaireGroupeSQL->getGroupeHerite($ancestor_ids) as $groupe_info) {
            if ($label === $this->getInheritedGroupLabel($groupe_info)) {
                return (int)$groupe_info['id_g'];
            }
        }
        return null;
    }

    /**
     * @throws NotFoundException
     */
    private function checkGroupesFromEntity(int $id_e, array $id_g_list): void
    {
        foreach ($id_g_list as $id_g) {
            $this->findGroupeFromEntity($id_e, $id_g);
        }
    }
}
