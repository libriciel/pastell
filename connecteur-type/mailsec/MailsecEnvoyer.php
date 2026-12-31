<?php

use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\UnavailableMailException;
use Pastell\Service\Annuaire\AnnuaireGroupeService;
use Pastell\Service\Annuaire\AnnuaireRoleService;
use Pastell\Service\Entite\EntityHierarchyService;
use Pastell\Service\Document\DocumentEmailRecipientType;
use Pastell\Service\Document\DocumentEmailService;
use Pastell\Service\Mailsec\MailsecReceiptService;

class MailsecEnvoyer extends ConnecteurTypeActionExecutor
{
    private const SENT_MAIL_NUMBER_FIELD = 'sent_mail_number';
    private const SEND_MAILSEC_ERROR = 'send-mailsec-error';

    private function getDocumentEmailService(): DocumentEmailService
    {
        return $this->objectInstancier->getInstance(DocumentEmailService::class);
    }

    private function getMailsecReceiptService(): MailsecReceiptService
    {
        return $this->objectInstancier->getInstance(MailsecReceiptService::class);
    }

    private function getAnnuaireRoleSQL(): AnnuaireRoleSQL
    {
        return $this->objectInstancier->getInstance(AnnuaireRoleSQL::class);
    }

    private function getAnnuaireGroupeSQL(): AnnuaireGroupeSQL
    {
        return $this->objectInstancier->getInstance(AnnuaireGroupeSQL::class);
    }

    private function getAnnuaireGroupeService(): AnnuaireGroupeService
    {
        return $this->objectInstancier->getInstance(AnnuaireGroupeService::class);
    }

    private function getAnnuaireRoleService(): AnnuaireRoleService
    {
        return $this->objectInstancier->getInstance(AnnuaireRoleService::class);
    }

    private function getEntityHierarchyService(): EntityHierarchyService
    {
        return $this->objectInstancier->getInstance(EntityHierarchyService::class);
    }

    /**
     * @throws NotFoundException
     * @throws UnrecoverableException
     */
    private function getMailSecConnecteur(): MailSec
    {
        /** @var MailSec $connector */
        $connector = $this->getConnecteur(MailsecConnecteur::CONNECTEUR_TYPE_ID);
        return $connector;
    }

    private function add2SendEmail(string $to, DocumentEmailRecipientType $type): void
    {
        $this->getDocumentEmailService()->addRecipient($this->id_d, $to, $type);
    }

    /**
     * @return bool
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Throwable
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function go()
    {
        $mailsecConnecteur = $this->getMailSecConnecteur();
        $numberOfRecipients = 0;
        $uniqueRecipients = [];

        foreach (DocumentEmailRecipientType::cases() as $type) {
            $typeMapped = $this->getMappingValue($type->value);
            $mail_to_send = $this->getMailToSend($typeMapped);

            foreach ($mail_to_send as $mail) {
                if (!in_array($mail, $uniqueRecipients, true)) {
                    $this->add2SendEmail($mail, $type);
                    $uniqueRecipients[] = $mail; // Ajoute l'adresse e-mail au tableau des destinataires uniques
                    ++$numberOfRecipients;
                }
            }
        }


        if ($numberOfRecipients === 0) {
            $this->changeAction(
                $this->getMappingValue(self::SEND_MAILSEC_ERROR),
                "Impossible d'envoyer le document car il n'y a pas de destinataires (groupe ou role vide)"
            );
            return false;
        }

        $this->getDonneesFormulaire()->setData(
            $this->getMappingValue(self::SENT_MAIL_NUMBER_FIELD),
            $numberOfRecipients
        );
        $mailsecConnecteur->sendAllMail($this->id_e, $this->id_d);

        $this->changeAction($this->action, 'Le document a été envoyé');
        $this->setLastMessage('Le document a été envoyé au(x) destinataire(s)');
        $this->getMailsecReceiptService()->updateReceipt($this->id_d);
        return true;
    }

    /**
     * @param $type
     * @return array
     * @throws NotFoundException
     */
    private function getMailToSend($type)
    {
        $mail_to_send_list = [];
        $donneesFormulaire = $this->getDonneesFormulaire();
        $lesMails = $donneesFormulaire->getFieldData($type)->getMailList();

        foreach ($lesMails as $mail) {
            $mail_to_send = $this->explodeMailToSend($mail);
            $mail_to_send_list = array_merge($mail_to_send, $mail_to_send_list);
        }
        return $mail_to_send_list;
    }

    private function explodeMailToSend($mail)
    {
        if (preg_match("/^groupe: \"(.*)\"$/u", $mail, $matches)) {
            $mail_to_send = $this->getEmailFromGroupe($matches[1]);
        } elseif (preg_match("/^role: \"(.*)\"$/u", $mail, $matches)) {
            $mail_to_send = $this->getEmailFromRole($matches[1]);
        } elseif (
            preg_match('/^groupe hérité de (.*): "(.*)"$/u', $mail, $matches) ||
            preg_match('/^groupe global: ".*"$/u', $mail, $matches)
        ) {
            $mail_to_send = $this->getEmailFromInheritedGroup($mail);
        } elseif (
            preg_match('/^rôle hérité de .*: ".*"$/u', $mail, $matches) ||
            preg_match('/^rôle global: ".*"$/u', $mail)
        ) {
            $mail_to_send = $this->getEmailFromInheritedRole($mail);
        } else {
            $mail_to_send = [$mail];
        }
        return $mail_to_send;
    }

    private function getEmailFromGroupe(string $groupe_name): array
    {
        $id_g = $this->getAnnuaireGroupeSQL()->getFromNom($this->id_e, $groupe_name);
        if ($id_g === false) {
            return [];
        }
        $utilisateur = $this->getAnnuaireGroupeSQL()->getAllUtilisateur($id_g);
        return $this->getFormattedEmailList($utilisateur);
    }

    private function getEmailFromRole(string $role_name): array
    {
        $id_r = $this->getAnnuaireRoleSQL()->getFromNom($this->id_e, $role_name);
        if ($id_r === false) {
            return [];
        }
        $utilisateur = $this->getAnnuaireRoleSQL()->getUtilisateur($id_r);
        return $this->getFormattedEmailList($utilisateur);
    }

    private function getEmailFromInheritedGroup(string $mail): array
    {
        $all_ancetre = $this->getEntityHierarchyService()->getAncestorIds((int)$this->id_e);
        $id_g = $this->getAnnuaireGroupeService()->findInheritedGroupId($all_ancetre, $mail);
        if ($id_g === null) {
            return [];
        }
        $utilisateur = $this->getAnnuaireGroupeSQL()->getAllUtilisateur($id_g);
        return $this->getFormattedEmailList($utilisateur);
    }

    private function getEmailFromInheritedRole(string $mail): array
    {
        $all_ancetre = $this->getEntityHierarchyService()->getAncestorIds((int)$this->id_e);
        $id_r = $this->getAnnuaireRoleService()->findInheritedRoleId($all_ancetre, $mail);
        if ($id_r === null) {
            return [];
        }
        $utilisateur = $this->getAnnuaireRoleSQL()->getUtilisateur($id_r);
        return $this->getFormattedEmailList($utilisateur);
    }

    private function getFormattedEmailList(array $utilisateur_list): array
    {
        $result = [];
        foreach ($utilisateur_list as $utilisateur_info) {
            if (empty($utilisateur_info[AnnuaireSQL::DESCRIPTION])) {
                $utilisateur_info[AnnuaireSQL::DESCRIPTION] = sprintf(
                    '%s %s',
                    $utilisateur_info['prenom'],
                    $utilisateur_info['nom']
                );
            }
            $result[] = sprintf(
                '"%s" <%s>',
                $utilisateur_info[AnnuaireSQL::DESCRIPTION],
                $utilisateur_info['email']
            );
        }
        return $result;
    }
}
