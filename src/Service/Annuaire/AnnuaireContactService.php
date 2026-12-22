<?php

declare(strict_types=1);

namespace Pastell\Service\Annuaire;

use AnnuaireGroupeSQL;
use AnnuaireSQL;
use BadRequestException;
use ConflictException;
use NotFoundException;

final class AnnuaireContactService
{
    private const GROUPES_QUERY_SIZE = 1000;

    public function __construct(
        private AnnuaireSQL $annuaireSQL,
        private AnnuaireGroupeSQL $annuaireGroupeSQL,
    ) {
    }

    /**
     * @throws NotFoundException
     */
    public function findContact(int $id_a): array
    {
        $contact_info = $this->annuaireSQL->getInfo($id_a);
        if (!$contact_info) {
            throw new NotFoundException("Le contact id_a=$id_a n'existe pas");
        }
        return $contact_info;
    }

    /**
     * @throws NotFoundException
     */
    public function findContactFromEntity(int $id_e, int $id_a): array
    {
        $contact_info = $this->annuaireSQL->getInfo($id_a);
        if (!$contact_info || (int)$contact_info['id_e'] !== $id_e) {
            throw new NotFoundException("Le contact id_a=$id_a n'existe pas dans l'entité id_e=$id_e");
        }
        return $contact_info;
    }

    /**
     * @throws NotFoundException
     */
    public function findContactIdFromLabel(int $id_e, string $contact_label): int
    {
        $email = '';
        $id_a = false;
        if (preg_match('/<([^>]*)>/u', $contact_label, $matches)) {
            $email = $matches[1];
            $id_a = $this->annuaireSQL->getFromEmail($id_e, $email);
        }
        if (!$id_a) {
            throw new NotFoundException("L'email $email est inconnu");
        }
        return (int)$id_a;
    }

    public function getContactLabel(array $contact_info): string
    {
        return '"' . $contact_info['description'] . '" <' . $contact_info['email'] . '>';
    }

    public function listContacts(int $id_e, int $offset, int $limit, string $search, int $id_g): array
    {
        return $this->withGroupes(
            $this->annuaireSQL->getUtilisateurList($id_e, $offset, $limit, $search, $id_g)
        );
    }

    public function listAllContacts(int $id_e): array
    {
        return $this->withGroupes($this->annuaireSQL->getUtilisateur($id_e));
    }

    public function countContacts(int $id_e, string $search, int $id_g): int
    {
        return (int)$this->annuaireSQL->getNbUtilisateur($id_e, $search, $id_g);
    }

    public function searchContactLabels(int $id_e, string $search): array
    {
        $label_list = [];
        foreach ($this->annuaireSQL->getListeMail($id_e, $search) as $contact_info) {
            $label_list[] = $this->getContactLabel($contact_info);
        }
        return $label_list;
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     */
    public function create(int $id_e, string $description, string $email): int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestException("$email n'est pas une adresse email valide");
        }
        if ($this->annuaireSQL->getFromEmail($id_e, $email)) {
            throw new ConflictException("$email existe déjà dans l'annuaire");
        }
        return $this->annuaireSQL->add($id_e, $description, $email);
    }

    /**
     * @throws BadRequestException
     * @throws ConflictException
     * @throws NotFoundException
     */
    public function edit(int $id_a, string $description, string $email): void
    {
        $contact_info = $this->findContact($id_a);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BadRequestException("$email n'est pas une adresse email valide");
        }
        if ($email !== $contact_info['email'] && $this->annuaireSQL->getFromEmail((int)$contact_info['id_e'], $email)) {
            throw new ConflictException("$email existe déjà dans l'annuaire");
        }
        $this->annuaireSQL->edit($id_a, $description, $email);
    }

    /**
     * @throws NotFoundException
     */
    public function delete(int $id_e, int $id_a): void
    {
        $this->findContactFromEntity($id_e, $id_a);
        $this->annuaireGroupeSQL->deleteFromAllGroupes($id_a);
        $this->annuaireSQL->delete($id_e, $id_a);
    }

    /**
     * @throws NotFoundException
     */
    public function deleteList(int $id_e, array $id_a_list): int
    {
        $nb_deleted = 0;
        foreach ($id_a_list as $id_a) {
            try {
                $this->delete($id_e, $id_a);
                $nb_deleted++;
            } catch (NotFoundException) {
                continue;
            }
        }
        if ($nb_deleted === 0) {
            throw new NotFoundException("Les contacts sélectionnés n'existent pas dans l'entité id_e=$id_e");
        }
        return $nb_deleted;
    }

    private function withGroupes(array $contact_list): array
    {
        $all_id_a = array_column($contact_list, 'id_a');
        $groupes_by_contact = [];
        foreach (array_chunk($all_id_a, self::GROUPES_QUERY_SIZE) as $id_a_list) {
            foreach ($this->annuaireGroupeSQL->getGroupesFromContacts($id_a_list) as $groupe_info) {
                $groupes_by_contact[$groupe_info['id_a']][] = $groupe_info;
            }
        }
        foreach ($contact_list as $i => $contact_info) {
            $contact_list[$i]['groupe'] = $groupes_by_contact[$contact_info['id_a']] ?? [];
        }
        return $contact_list;
    }
}
