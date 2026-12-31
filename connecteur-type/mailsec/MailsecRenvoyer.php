<?php

use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\UnavailableMailException;
use Pastell\Service\Mailsec\MailsecReceiptService;

class MailsecRenvoyer extends ConnecteurTypeActionExecutor
{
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

    private function getMailsecReceiptService(): MailsecReceiptService
    {
        return $this->objectInstancier->getInstance(MailsecReceiptService::class);
    }

    /**
     * @return bool
     * @throws NotFoundException
     * @throws UnrecoverableException
     * @throws Throwable
     * @throws Exception
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws InvalidTemplateException
     */
    public function go()
    {
        $recuperateur = new Recuperateur($_POST);
        $id_de = $recuperateur->getInt('id_de');

        if ($id_de) {
            $this->setLastMessage("Un email a été renvoyé au destinataire");
            $this->getMailSecConnecteur()->sendOneMail($this->id_e, $this->id_d, $id_de);
        } else {
            $this->getMailSecConnecteur()->resendUnopenedEmails($this->id_e, $this->id_d);
            $this->addActionOK("Un email a été renvoyé à tous les destinataires n'ayant pas ouvert le précédent");
        }
        $this->getMailsecReceiptService()->updateReceipt($this->id_d);
        return true;
    }
}
