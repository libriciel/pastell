<?php

declare(strict_types=1);

namespace Pastell\Service\Document;

use Action;
use DocumentActionEntiteSQL;
use DocumentSQL;
use DocumentTypeFactory;
use ForbiddenException;
use NotFoundException;

final class DocumentFieldEditabilityService
{
    // Without editable content, every field is editable after these actions and none after the others
    private const FREELY_EDITABLE_ACTION_LIST = [Action::CREATION, Action::MODIFICATION];

    public function __construct(
        private readonly DocumentSQL $documentSQL,
        private readonly DocumentActionEntiteSQL $documentActionEntiteSQL,
        private readonly DocumentTypeFactory $documentTypeFactory,
    ) {
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function checkFieldIsEditable(int $id_e, string $id_d, string $field): void
    {
        $editable_field_list = $this->getEditableFieldList($id_e, $id_d);
        if ($editable_field_list && !\in_array($field, $editable_field_list, true)) {
            throw new ForbiddenException("Le contenu de $field n'est pas éditable");
        }
    }

    /**
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    private function getEditableFieldList(int $id_e, string $id_d): array
    {
        $document_info = $this->documentSQL->getInfo($id_d);
        if (!$document_info) {
            throw new NotFoundException("Le document $id_d n'existe pas");
        }
        $last_action = $this->documentActionEntiteSQL->getLastActionNotModif($id_e, $id_d);
        $editable_field_list = $this->documentTypeFactory
            ->getFluxDocumentType($document_info['type'])
            ->getAction()
            ->getEditableContent($last_action);

        if (!\in_array($last_action, self::FREELY_EDITABLE_ACTION_LIST, true) && !$editable_field_list) {
            throw new ForbiddenException("Ce document n'est pas modifiable");
        }
        return $editable_field_list ?: [];
    }
}
