<?php

declare(strict_types=1);

namespace Pastell\Service\Annuaire;

final class AnnuaireExportService
{
    public function __construct(
        private readonly AnnuaireContactService $annuaireContactService,
    ) {
    }

    public function export(int $id_e): string
    {
        $stream = fopen('php://temp', 'w');

        foreach ($this->annuaireContactService->listAllContacts($id_e) as $contact_info) {
            $line = [$contact_info['email'], $contact_info['description']];
            foreach ($contact_info['groupe'] as $groupe_info) {
                $line[] = $groupe_info['nom'];
            }
            fputcsv($stream, $line, ',', escape: '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content;
    }
}
