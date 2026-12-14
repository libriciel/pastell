<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use ActionChange;
use ActionExecutorFactory;
use DocumentCreationService;
use DocumentEmailReponseSQL;
use DocumentEmailSQL;
use DocumentSQL;
use DocumentTypeFactory;
use FileUploader;
use JournalEventType;
use JsonException;
use Mailsec\Exception\NotEditableResponseException;
use Mailsec\Exception\UnableToExecuteActionException;
use MailSecInfo;
use NotificationMail;
use Pastell\Service\Journal\JournalEntryService;
use Recuperateur;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use UnrecoverableException;

final class MailsecResponseService
{
    private const SYSTEM_ID_U = 0;
    private const MODIFICATION_RESPONSE_ID_U = -1;
    // TODO: PA 5, delete this `modification-reponse`
    private const MODIFICATION_RESPONSE_ACTION = 'modification-reponse';
    private const ANSWERED_MAIL_ACTION = 'compute_answered_mail';
    private const VALIDATION_ACTION = 'validation';
    private const RESPONSE_NOTIFICATION_ACTION = 'reponse';

    public function __construct(
        private readonly DocumentSQL $documentSQL,
        private readonly DocumentEmailSQL $documentEmailSQL,
        private readonly DocumentEmailReponseSQL $documentEmailReponseSQL,
        private readonly DocumentCreationService $documentCreationService,
        private readonly DocumentTypeFactory $documentTypeFactory,
        private readonly ActionExecutorFactory $actionExecutorFactory,
        private readonly ActionChange $actionChange,
        private readonly JournalEntryService $journalEntryService,
        private readonly NotificationMail $notificationMail,
    ) {
    }

    public function save(MailSecInfo $mailSecInfo, Recuperateur $recuperateur, FileUploader $fileUploader): void
    {
        $donneesFormulaireReponse = $mailSecInfo->donneesFormulaireReponse;
        $donneesFormulaireReponse->saveTab($recuperateur, $fileUploader, 0);
        $this->documentSQL->setTitre($mailSecInfo->id_d_reponse, $donneesFormulaireReponse->getTitre());
    }

    /**
     * @throws UnrecoverableException
     */
    public function checkIsValidable(MailSecInfo $mailSecInfo): void
    {
        $donneesFormulaireReponse = $mailSecInfo->donneesFormulaireReponse;
        if (!$donneesFormulaireReponse->isValidable()) {
            throw new UnrecoverableException((string) $donneesFormulaireReponse->getLastError());
        }
    }

    /**
     * @throws NotEditableResponseException
     */
    public function checkResponseCanBeEdited(MailSecInfo $mailSecInfo): void
    {
        if (!$mailSecInfo->has_flux_reponse || $mailSecInfo->has_reponse) {
            throw new NotEditableResponseException();
        }
    }

    /**
     * @throws UnrecoverableException
     */
    public function createDocumentResponse(MailSecInfo $mailSecInfo): MailSecInfo
    {
        $id_d_reponse = $this->documentEmailReponseSQL->getDocumentReponseId($mailSecInfo->id_de);
        if (!$id_d_reponse) {
            $id_d_reponse = $this->documentCreationService->createDocumentWithoutAuthorizationChecking(
                $mailSecInfo->id_e,
                $mailSecInfo->flux_reponse
            );
            $this->documentEmailReponseSQL->addDocumentReponseId($mailSecInfo->id_de, $id_d_reponse);
        }
        $mailSecInfo->id_d_reponse = $id_d_reponse;
        return $mailSecInfo;
    }

    /**
     * @throws NotEditableResponseException
     * @throws UnableToExecuteActionException
     * @throws TransportExceptionInterface
     * @throws JsonException
     */
    public function validateResponse(MailSecInfo $mailSecInfo): void
    {
        $this->checkResponseCanBeEdited($mailSecInfo);

        if ($this->hasModificationResponseAction($mailSecInfo->type_document)) {
            $this->executeModificationResponseAction($mailSecInfo);
        } else {
            $this->documentEmailSQL->setReponse(
                $mailSecInfo->id_de,
                \json_encode($this->getResponseData($mailSecInfo), \JSON_THROW_ON_ERROR)
            );
        }

        $this->actionExecutorFactory->executeOnDocument(
            $mailSecInfo->id_e,
            self::SYSTEM_ID_U,
            $mailSecInfo->id_d,
            self::ANSWERED_MAIL_ACTION
        );
        $this->actionChange->addAction(
            $mailSecInfo->id_d_reponse,
            $mailSecInfo->id_e,
            self::SYSTEM_ID_U,
            self::VALIDATION_ACTION,
            'Validation du document par ' . $mailSecInfo->email,
        );

        $response_title = $mailSecInfo->donneesFormulaireReponse->getTitre();
        $this->journalEntryService->add(
            JournalEventType::SECURE_MAIL,
            $mailSecInfo->id_e,
            $mailSecInfo->id_d_reponse,
            'Validation',
            \sprintf(
                '%s a validé le document %s (id_de = %s)',
                $mailSecInfo->email,
                $response_title,
                $mailSecInfo->id_de
            )
        );
        $this->journalEntryService->add(
            JournalEventType::SECURE_MAIL,
            $mailSecInfo->id_e,
            $mailSecInfo->id_d,
            'Validation',
            \sprintf(
                '%s a validé une réponse pour le document %s (id_de = %s)',
                $mailSecInfo->email,
                $response_title,
                $mailSecInfo->id_de
            )
        );

        $this->documentEmailReponseSQL->validateReponse($mailSecInfo->id_de);

        $this->notificationMail->notify(
            $mailSecInfo->id_e,
            $mailSecInfo->id_d,
            self::RESPONSE_NOTIFICATION_ACTION,
            $mailSecInfo->type_document,
            'Une réponse a été apportée à ce mail sécurisé.'
        );
    }

    private function hasModificationResponseAction(string $document_type): bool
    {
        return (bool) $this->documentTypeFactory
            ->getFluxDocumentType($document_type)
            ->getAction()
            ->getActionClass(self::MODIFICATION_RESPONSE_ACTION);
    }

    /**
     * @throws UnableToExecuteActionException
     */
    private function executeModificationResponseAction(MailSecInfo $mailSecInfo): void
    {
        $result = $this->actionExecutorFactory->executeOnDocument(
            $mailSecInfo->id_e,
            self::MODIFICATION_RESPONSE_ID_U,
            $mailSecInfo->id_d,
            self::MODIFICATION_RESPONSE_ACTION,
            [],
            false,
            ['mailSecInfo' => $mailSecInfo]
        );
        if (!$result) {
            throw new UnableToExecuteActionException($this->actionExecutorFactory->getLastMessage());
        }
    }

    private function getResponseData(MailSecInfo $mailSecInfo): array
    {
        $donneesFormulaireReponse = $mailSecInfo->donneesFormulaireReponse;
        $response_data = [];
        foreach ($donneesFormulaireReponse->getFormulaire()->getIndexedFields() as $field_id => $field_label) {
            if (!$donneesFormulaireReponse->getFieldData($field_id)->getField()->isFile()) {
                $response_data[$field_label] = $donneesFormulaireReponse->get($field_id);
            }
        }
        return $response_data;
    }
}
