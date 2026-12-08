<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use DocumentSQL;
use FileUploader;
use MailSecInfo;
use Recuperateur;
use UnrecoverableException;

final class MailsecResponseService
{
    public function __construct(
        private readonly DocumentSQL $documentSQL,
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
}
