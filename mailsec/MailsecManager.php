<?php

declare(strict_types=1);

namespace Mailsec;

use Exception;
use JsonException;
use Libriciel\OfficeClients\Exception\ConnectionException;
use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\UnavailableMailException;
use Mailsec\Exception\MissingPasswordException;
use Mailsec\Exception\NotEditableResponseException;
use Mailsec\Exception\UnableToExecuteActionException;
use MailSecInfo;
use NotFoundException;
use ObjectInstancier;
use Pastell\Service\Mailsec\MailsecAccessService;
use Pastell\Service\Mailsec\MailsecFileService;
use Pastell\Service\Mailsec\MailsecReceiptService;
use Pastell\Service\Mailsec\MailsecResponseService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use UnrecoverableException;

/**
 * @deprecated 4.1.27 Use MailsecAccessService, MailsecReceiptService, MailsecResponseService and MailsecFileService
 *     instead
 */
final class MailsecManager
{
    public function __construct(
        private readonly ObjectInstancier $objectInstancier,
    ) {
    }

    private function getMailsecAccessService(): MailsecAccessService
    {
        return $this->objectInstancier->getInstance(MailsecAccessService::class);
    }

    private function getMailsecReceiptService(): MailsecReceiptService
    {
        return $this->objectInstancier->getInstance(MailsecReceiptService::class);
    }

    private function getMailsecResponseService(): MailsecResponseService
    {
        return $this->objectInstancier->getInstance(MailsecResponseService::class);
    }

    /**
     * @deprecated 4.1.27 Use MailsecAccessService::getMailsecInfo() instead
     * @throws MissingPasswordException
     * @throws NotFoundException
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws TransportExceptionInterface
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function getMailsecInfo(string $key, Request $request, bool $checkPassword = true): MailSecInfo
    {
        return $this->getMailsecAccessService()->getMailsecInfo($key, $request, $checkPassword);
    }

    /**
     * @deprecated 4.1.27 Use MailsecAccessService::peekMailsecInfo() instead
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws MissingPasswordException
     * @throws NotFoundException
     */
    public function peekMailsecInfo(string $key, Request $request): MailSecInfo
    {
        return $this->getMailsecAccessService()->peekMailsecInfo($key, $request);
    }

    /**
     * @deprecated 4.1.27 Use MailsecAccessService::peekMailsecInfo() instead
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws MissingPasswordException
     * @throws NotFoundException
     */
    public function checkRecipientAccess(string $key, Request $request): void
    {
        $this->getMailsecAccessService()->peekMailsecInfo($key, $request);
    }

    /**
     * @deprecated 4.1.27 Use MailsecFileService::isFieldExposed() instead
     */
    public function isFieldExposed(?\DonneesFormulaire $donneesFormulaire, string $field): bool
    {
        return $this->objectInstancier->getInstance(MailsecFileService::class)
            ->isFieldExposed($donneesFormulaire, $field);
    }

    /**
     * @deprecated 4.1.27 Use MailsecAccessService::verifyPassword() instead
     * @throws InvalidKeyException
     * @throws NotFoundException
     */
    public function verifyPassword(string $key, string $password): bool
    {
        return $this->getMailsecAccessService()->verifyPassword($key, $password);
    }

    /**
     * @deprecated 4.1.27 Use MailsecResponseService::checkResponseCanBeEdited() instead
     * @throws NotEditableResponseException
     */
    public function checkResponseCanBeEdited(MailSecInfo $mailSecInfo): void
    {
        $this->getMailsecResponseService()->checkResponseCanBeEdited($mailSecInfo);
    }

    /**
     * @deprecated 4.1.27 Use MailsecResponseService::validateResponse() instead
     * @throws NotEditableResponseException
     * @throws TransportExceptionInterface
     * @throws UnableToExecuteActionException
     * @throws JsonException
     */
    public function validateResponse(MailSecInfo $mailSecInfo): void
    {
        $this->getMailsecResponseService()->validateResponse($mailSecInfo);
    }

    /**
     * @deprecated 4.1.27 Use MailsecResponseService::createDocumentResponse() instead
     * @throws UnrecoverableException
     */
    public function createDocumentResponse(MailSecInfo $mailSecInfo): MailSecInfo
    {
        return $this->getMailsecResponseService()->createDocumentResponse($mailSecInfo);
    }

    /**
     * @deprecated 4.1.27 Use MailsecReceiptService::generateReceipt() instead
     * @throws ConnectionException
     * @throws InvalidTemplateException
     */
    public function generateReceipt(MailSecInfo $info): string
    {
        return $this->getMailsecReceiptService()->generateReceipt($info);
    }

    /**
     * @deprecated 4.1.27 Use MailsecReceiptService::updateReceipt() instead
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws NotFoundException
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function updateReceipt(string $id_d): void
    {
        $this->getMailsecReceiptService()->updateReceipt($id_d);
    }
}
