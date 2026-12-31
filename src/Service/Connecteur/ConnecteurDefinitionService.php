<?php

declare(strict_types=1);

namespace Pastell\Service\Connecteur;

use ConnecteurDefinitionFiles;
use DocumentType;
use DocumentTypeFactory;
use UnrecoverableException;

final class ConnecteurDefinitionService
{
    public function __construct(
        private readonly ConnecteurDefinitionFiles $connecteurDefinitionFiles,
        private readonly DocumentTypeFactory $documentTypeFactory,
    ) {
    }

    public function getAll(bool $global, bool $is_entite_racine = false): array
    {
        return $global
            ? $this->connecteurDefinitionFiles->getAllConnecteursGlobaux()
            : $this->connecteurDefinitionFiles->getAllConnecteursEntite($is_entite_racine);
    }

    public function isAllowedOnEntiteRacine(string $id_connecteur): bool
    {
        return $this->connecteurDefinitionFiles->isAllowedOnEntiteRacineById($id_connecteur);
    }

    public function exists(string $id_connecteur, bool $global): bool
    {
        return (bool)$this->connecteurDefinitionFiles->getInfo($id_connecteur, (int)$global);
    }

    /**
     * @throws UnrecoverableException
     */
    public function getType(string $id_connecteur, bool $global): string
    {
        $definition = $this->connecteurDefinitionFiles->getInfo($id_connecteur, (int)$global);
        if (!$definition) {
            throw new UnrecoverableException("Aucun connecteur du type « $id_connecteur »");
        }
        return (string)$definition['type'];
    }

    public function getDocumentType(array $connecteur_info): DocumentType
    {
        return $connecteur_info['global']
            ? $this->documentTypeFactory->getGlobalDocumentType($connecteur_info['id_connecteur'])
            : $this->documentTypeFactory->getEntiteDocumentType($connecteur_info['id_connecteur']);
    }

    /**
     * @throws UnrecoverableException
     */
    public function getChoiceActionName(array $connecteur_info, string $field_name): string
    {
        $field = $this->getDocumentType($connecteur_info)->getFormulaire()->getField($field_name);
        if (!$field) {
            throw new UnrecoverableException("Le champ $field_name n'existe pas");
        }
        return (string)$field->getProperties('choice-action');
    }
}
