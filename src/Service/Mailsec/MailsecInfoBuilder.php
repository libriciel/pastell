<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use DocumentEmailReponseSQL;
use DocumentSQL;
use DocumentTypeFactory;
use DonneesFormulaireFactory;
use EntiteSQL;
use MailSecInfo;
use NotFoundException;
use Pastell\Service\Document\DocumentEmailRecipientType;
use Pastell\Service\Document\DocumentRoleService;

final class MailsecInfoBuilder
{
    private const RECIPIENT_FLUX_SUFFIX = '-destinataire';
    private const DEFAULT_RECIPIENT_FLUX = 'mailsec-destinataire';
    private const RESPONSE_FLUX_SUFFIX = '-reponse';

    public function __construct(
        private readonly DocumentRoleService $documentRoleService,
        private readonly EntiteSQL $entiteSQL,
        private readonly DocumentSQL $documentSQL,
        private readonly DocumentTypeFactory $documentTypeFactory,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly DocumentEmailReponseSQL $documentEmailReponseSQL,
    ) {
    }

    /**
     * @throws NotFoundException
     */
    public function build(array $document_email_info): MailSecInfo
    {
        $mailSecInfo = new MailSecInfo();
        $mailSecInfo->key = $document_email_info['key'];
        $mailSecInfo->id_de = $document_email_info['id_de'];
        $mailSecInfo->id_d = $document_email_info['id_d'];
        $mailSecInfo->type_destinataire = $document_email_info['type_destinataire'];
        $mailSecInfo->reponse = $document_email_info['reponse'];
        $mailSecInfo->has_reponse = (bool) $mailSecInfo->reponse;
        $mailSecInfo->email = $document_email_info['email'];

        $mailSecInfo->id_e = $this->documentRoleService->getEntiteIdWithRole(
            $mailSecInfo->id_d,
            DocumentRoleService::EDITEUR
        );
        $mailSecInfo->denomination_entite = $this->entiteSQL->getInfo($mailSecInfo->id_e)['denomination'];
        $mailSecInfo->type_document = $this->documentSQL->getInfo($mailSecInfo->id_d)['type'];
        $mailSecInfo->flux_destinataire = $this->getRecipientFlux($mailSecInfo->type_document);
        $mailSecInfo->donneesFormulaire = $this->donneesFormulaireFactory->get(
            $mailSecInfo->id_d,
            $mailSecInfo->flux_destinataire
        );
        return $mailSecInfo;
    }

    /**
     * @throws NotFoundException
     */
    public function refreshRecipientForm(MailSecInfo $mailSecInfo): void
    {
        $mailSecInfo->donneesFormulaire = $this->donneesFormulaireFactory->get(
            $mailSecInfo->id_d,
            $mailSecInfo->flux_destinataire
        );
        $mailSecInfo->donneesFormulaire->getFormulaire()->setTabNumber(0);
        $mailSecInfo->fieldDataList = $mailSecInfo->donneesFormulaire->getFieldDataList('', 0);
    }

    /**
     * @throws NotFoundException
     */
    public function setResponseInfo(MailSecInfo $mailSecInfo): void
    {
        $mailSecInfo->flux_reponse = $this->getResponseFlux(
            $mailSecInfo->type_document,
            $mailSecInfo->type_destinataire
        );
        $mailSecInfo->has_flux_reponse = (bool) $mailSecInfo->flux_reponse;
        if (!$mailSecInfo->has_flux_reponse) {
            return;
        }

        $mailSecInfo->id_d_reponse = $this->documentEmailReponseSQL->getDocumentReponseId($mailSecInfo->id_de);
        $response_info = $this->documentEmailReponseSQL->getInfo($mailSecInfo->id_de);
        $mailSecInfo->has_reponse = $response_info['has_reponse'] ?? false;

        $mailSecInfo->donneesFormulaireReponse = $this->donneesFormulaireFactory->get(
            $mailSecInfo->id_d_reponse,
            $mailSecInfo->flux_reponse
        );
        $mailSecInfo->donneesFormulaireReponse->getFormulaire()->setTabNumber(0);
        $mailSecInfo->fieldDataListReponse = $mailSecInfo->donneesFormulaireReponse->getFieldDataList('', 0);
    }

    public function getRecipientFlux(string $document_type): string
    {
        $recipient_flux = $document_type . self::RECIPIENT_FLUX_SUFFIX;
        if (!$this->documentTypeFactory->isTypePresent($recipient_flux)) {
            return self::DEFAULT_RECIPIENT_FLUX;
        }
        return $recipient_flux;
    }

    private function getResponseFlux(string $document_type, string $recipient_type): string|false
    {
        $response_flux = $document_type . self::RESPONSE_FLUX_SUFFIX;
        if (
            $recipient_type !== DocumentEmailRecipientType::TO->value
            || !$this->documentTypeFactory->isTypePresent($response_flux)
        ) {
            return false;
        }
        return $response_flux;
    }
}
