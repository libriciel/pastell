<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use ActionExecutorFactory;
use DocumentEmailSQL;
use DocumentSQL;
use DonneesFormulaire;
use DonneesFormulaireFactory;
use Exception;
use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\MissingPasswordException;
use Mailsec\Exception\UnavailableMailException;
use MailSecInfo;
use NotFoundException;
use Pastell\Service\Document\DocumentEmailReadService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class MailsecAccessService
{
    private const SYSTEM_ID_U = 0;
    private const READ_MAIL_ACTION = 'compute_read_mail';
    private const PASSWORD_FIELD = 'password';

    public function __construct(
        private readonly DocumentEmailSQL $documentEmailSQL,
        private readonly DocumentSQL $documentSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly DocumentEmailReadService $documentEmailReadService,
        private readonly ActionExecutorFactory $actionExecutorFactory,
        private readonly MailsecInfoBuilder $mailsecInfoBuilder,
        private readonly MailsecReceiptService $mailsecReceiptService,
    ) {
    }

    /**
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws MissingPasswordException
     * @throws NotFoundException
     * @throws TransportExceptionInterface
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function getMailsecInfo(string $key, Request $request, bool $check_password = true): MailSecInfo
    {
        $mailSecInfo = $this->getRecipientMailsecInfo($key, $request, $check_password);

        $this->documentEmailReadService->read($mailSecInfo->key);
        $this->actionExecutorFactory->executeOnDocument(
            $mailSecInfo->id_e,
            self::SYSTEM_ID_U,
            $mailSecInfo->id_d,
            self::READ_MAIL_ACTION
        );

        // The previous actions may have updated the form
        $this->mailsecInfoBuilder->refreshRecipientForm($mailSecInfo);
        $this->mailsecInfoBuilder->setResponseInfo($mailSecInfo);
        $this->mailsecReceiptService->addReceipt($mailSecInfo);
        return $mailSecInfo;
    }

    /**
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws MissingPasswordException
     * @throws NotFoundException
     */
    public function peekMailsecInfo(string $key, Request $request): MailSecInfo
    {
        $mailSecInfo = $this->getRecipientMailsecInfo($key, $request, true);
        $this->mailsecInfoBuilder->setResponseInfo($mailSecInfo);
        return $mailSecInfo;
    }

    /**
     * @throws InvalidKeyException
     * @throws NotFoundException
     */
    public function verifyPassword(string $key, string $password): bool
    {
        $document_email_info = $this->documentEmailSQL->getByKey($key);
        if (!$document_email_info) {
            throw new InvalidKeyException('Unable to find key');
        }
        $donneesFormulaire = $this->getRecipientDonneesFormulaire($document_email_info['id_d']);
        return $donneesFormulaire->get(self::PASSWORD_FIELD) === $password;
    }

    /**
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws MissingPasswordException
     * @throws NotFoundException
     */
    private function getRecipientMailsecInfo(string $key, Request $request, bool $check_password): MailSecInfo
    {
        $mailSecInfo = $this->mailsecInfoBuilder->build($this->getAvailableMailInfo($key));
        if ($check_password) {
            $this->checkPassword($mailSecInfo->donneesFormulaire, $key, $request);
        }
        return $mailSecInfo;
    }

    /**
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     */
    private function getAvailableMailInfo(string $key): array
    {
        $document_email_info = $this->documentEmailSQL->getByKey($key);
        if (!$document_email_info) {
            throw new InvalidKeyException('Unable to find key');
        }
        if ($document_email_info['non_recu']) {
            throw new UnavailableMailException('Email no longer available');
        }
        return $document_email_info;
    }

    /**
     * @throws NotFoundException
     */
    private function getRecipientDonneesFormulaire(string $id_d): DonneesFormulaire
    {
        $document_type = $this->documentSQL->getInfo($id_d)['type'];
        return $this->donneesFormulaireFactory->get($id_d, $this->mailsecInfoBuilder->getRecipientFlux($document_type));
    }

    /**
     * @throws MissingPasswordException
     */
    private function checkPassword(DonneesFormulaire $donneesFormulaire, string $key, Request $request): void
    {
        $ip = $request->getClientIp();
        if (
            $donneesFormulaire->get(self::PASSWORD_FIELD)
            && $request->getSession()->get("consult_ok_{$key}_{$ip}") === null
        ) {
            throw new MissingPasswordException('Password is missing');
        }
    }
}
