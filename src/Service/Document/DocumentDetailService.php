<?php

declare(strict_types=1);

namespace Pastell\Service\Document;

use ActionPossible;
use DocumentSQL;
use DonneesFormulaireFactory;
use Exception;
use NotFoundException;

final class DocumentDetailService
{
    public function __construct(
        private readonly DocumentSQL $documentSQL,
        private readonly DonneesFormulaireFactory $donneesFormulaireFactory,
        private readonly DocumentEmailService $documentEmailService,
        private readonly DocumentEntiteService $documentEntiteService,
        private readonly ActionPossible $actionPossible,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws Exception
     */
    public function getDetail(int $id_e, int $id_u, string $id_d): array
    {
        $document_info = $this->documentSQL->getInfo($id_d);
        $document_detail = [
            'info' => $document_info,
            'data' => $this->donneesFormulaireFactory->get($id_d, $document_info['type'])->getRawDataWithoutPassword(),
        ];

        $email_info_list = $this->documentEmailService->getRecipientsWithoutKey($id_d);
        if ($email_info_list) {
            $document_detail['email_info'] = $email_info_list;
        }
        $email_response_list = $this->documentEmailService->getResponses($id_d);
        if ($email_response_list) {
            $document_detail['email_reponse'] = $email_response_list;
        }

        $document_detail['action_possible'] = $this->actionPossible->getActionPossible($id_e, $id_u, $id_d);
        $document_detail['last_action'] = $this->documentEntiteService->getLastActionInfo($id_e, $id_d) ?? false;
        return $document_detail;
    }

    /**
     * @throws NotFoundException
     */
    public function getValidationError(string $id_d): ?string
    {
        $donneesFormulaire = $this->donneesFormulaireFactory->get($id_d);
        if ($donneesFormulaire->isValidable()) {
            return null;
        }
        return (string) $donneesFormulaire->getLastError();
    }

    public function clearCache(): void
    {
        $this->donneesFormulaireFactory->clearCache();
        $this->documentSQL->clearCache();
    }
}
