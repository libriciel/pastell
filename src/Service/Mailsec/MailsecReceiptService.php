<?php

declare(strict_types=1);

namespace Pastell\Service\Mailsec;

use DocumentEmailReponseSQL;
use DocumentEmailSQL;
use Exception;
use Libriciel\OfficeClients\Exception\ConnectionException;
use Libriciel\OfficeClients\Fusion\Exception\InvalidTemplateException;
use Libriciel\OfficeClients\Fusion\Type\ContentType;
use Libriciel\OfficeClients\Fusion\Type\FieldType;
use Libriciel\OfficeClients\Fusion\Type\IterationType;
use Libriciel\OfficeClients\Fusion\Type\PartType;
use Mailsec\Exception\InvalidKeyException;
use Mailsec\Exception\UnavailableMailException;
use Mailsec\OfficeClient;
use MailSecInfo;
use NotFoundException;

final class MailsecReceiptService
{
    private const RESPONSE_TEMPLATE_PATH = '/connector/mailsec/accuse_notification_reponse_template.odt';
    private const SIMPLE_TEMPLATE_PATH = '/connector/mailsec/accuse_notification_simple_template.odt';
    private const RECEIPT_FIELD = 'accuse_notification';
    private const RECEIPT_FILE_NAME = 'accuse_notification.pdf';
    private const GENERATED_RECEIPT_FIELD = 'generated_receipt';
    private const NOT_DONE = 'non';

    public function __construct(
        private readonly DocumentEmailSQL $documentEmailSQL,
        private readonly DocumentEmailReponseSQL $documentEmailReponseSQL,
        private readonly OfficeClient $officeClient,
        private readonly MailsecInfoBuilder $mailsecInfoBuilder,
        private readonly string $data_dir,
    ) {
    }

    /**
     * @throws ConnectionException
     * @throws InvalidTemplateException
     */
    public function generateReceipt(MailSecInfo $mailSecInfo): string
    {
        $recipient_id_list = $this->documentEmailSQL->getAllRecipientIds($mailSecInfo->id_d);
        $has_response = $this->hasResponse($recipient_id_list);
        $template_path = $this->data_dir . ($has_response ? self::RESPONSE_TEMPLATE_PATH : self::SIMPLE_TEMPLATE_PATH);

        $mainPart = new PartType();
        $mainPart->addElement(
            new FieldType(
                'titre',
                $mailSecInfo->donneesFormulaire->getFieldData('objet')->getValue()[0] ?: 'sans titre',
                'text'
            )
        );
        $mainPart->addElement(new FieldType('type_document', $mailSecInfo->type_document, 'text'));
        $mainPart->addElement(new FieldType('entite', $mailSecInfo->denomination_entite, 'text'));

        $document_list = $this->getDocumentList($mailSecInfo);
        $mainPart->addElement(new FieldType('nombre_documents', (string) count($document_list), 'text'));
        $mainPart->addElement($this->getDocumentIteration($mailSecInfo, $document_list));

        $mainPart->addElement($this->getRecipientIteration($mailSecInfo->id_d, $recipient_id_list, $has_response));

        $mainPart->addElement(new FieldType('date', date('Y-m-d H:i:s'), 'date'));
        $mainPart->addElement(
            new ContentType(
                'odt_content',
                'accuse_notification.odt',
                'application/vnd.oasis.opendocument.text',
                'binary',
                file_get_contents($template_path)
            )
        );
        return $this->officeClient->fusion($template_path, $mainPart);
    }

    /**
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function addReceipt(MailSecInfo $mailSecInfo): bool
    {
        try {
            $odt_content = $this->generateReceipt($mailSecInfo);
            $pdf_content = $this->officeClient->convertToPdf($odt_content);
        } catch (ConnectionException) {
            // The office services are unreachable: the receipt is generated on a later access
            return false;
        }
        $mailSecInfo->donneesFormulaire->addFileFromData(self::RECEIPT_FIELD, self::RECEIPT_FILE_NAME, $pdf_content);
        return true;
    }

    /**
     * @throws InvalidKeyException
     * @throws UnavailableMailException
     * @throws NotFoundException
     * @throws InvalidTemplateException
     * @throws Exception
     */
    public function updateReceipt(string $id_d): void
    {
        $document_email_info = $this->documentEmailSQL->getAllByDocument($id_d)[0] ?? null;
        if (!$document_email_info) {
            throw new InvalidKeyException('Unable to find document');
        }
        if ($document_email_info['non_recu']) {
            throw new UnavailableMailException('Email no longer available');
        }

        $mailSecInfo = $this->mailsecInfoBuilder->build($document_email_info);
        $this->mailsecInfoBuilder->refreshRecipientForm($mailSecInfo);

        if ($this->addReceipt($mailSecInfo)) {
            $mailSecInfo->donneesFormulaire->setData(self::GENERATED_RECEIPT_FIELD, true);
        }
    }

    private function hasResponse(array $recipient_id_list): bool
    {
        foreach ($recipient_id_list as $id_de) {
            if ($this->documentEmailReponseSQL->getInfo($id_de)) {
                return true;
            }
        }
        return false;
    }

    private function getDocumentList(MailSecInfo $mailSecInfo): array
    {
        $document_list = [];
        foreach ($mailSecInfo->donneesFormulaire->getFormulaire()->getAllFields() as $field) {
            if ($field->getProperties('type') !== 'file') {
                continue;
            }
            $file_name_list = $mailSecInfo->donneesFormulaire->getFieldData($field->getName())->getValue();
            if (!$file_name_list[0]) {
                continue;
            }
            $document_list[] = [
                'champ_document' => $field->getName(),
                'libelle' => $field->getProperties('name'),
                'value' => $file_name_list,
            ];
        }
        return $document_list;
    }

    private function getDocumentIteration(MailSecInfo $mailSecInfo, array $document_list): IterationType
    {
        if (!$document_list) {
            return new IterationType('documents');
        }
        $documentIteration = new IterationType('table_documents');
        foreach ($document_list as $document_info) {
            foreach ($document_info['value'] as $file_num => $file_name) {
                $file_path = $mailSecInfo->donneesFormulaire->getFilePath($document_info['champ_document'], $file_num);
                $documentPart = new PartType();
                $documentPart->addElement(new FieldType('champ_document', $document_info['libelle'], 'text'));
                $documentPart->addElement(new FieldType('nom_document', $file_name, 'text'));
                $documentPart->addElement(new FieldType('empreinte_document', hash_file('sha256', $file_path), 'text'));
                $documentIteration->addPart($documentPart);
            }
        }
        return $documentIteration;
    }

    private function getRecipientIteration(string $id_d, array $recipient_id_list, bool $has_response): IterationType
    {
        $response_list = $this->documentEmailReponseSQL->getAllReponse($id_d);
        $recipientIteration = new IterationType('table_destinataires');
        foreach ($recipient_id_list as $id_de) {
            $recipient_info = $this->documentEmailSQL->getById($id_de);
            $read_date = $recipient_info['lu'] === 1 ? $recipient_info['date_lecture'] : self::NOT_DONE;

            $recipientPart = new PartType();
            $recipientPart->addElement(new FieldType('email_destinataire', $recipient_info['email'], 'text'));
            $recipientPart->addElement(
                new FieldType('type_destinataire', $recipient_info['type_destinataire'], 'text')
            );
            $recipientPart->addElement(new FieldType('date_envoi', $recipient_info['date_envoie'], 'date'));
            $recipientPart->addElement(new FieldType('dernier_envoi', $recipient_info['date_renvoi'], 'date'));
            $recipientPart->addElement(new FieldType('nombre_envois', (string) $recipient_info['nb_renvoi'], 'text'));
            $recipientPart->addElement(new FieldType('lecture', $read_date, 'text'));
            if ($has_response) {
                $recipientPart->addElement(
                    new FieldType('date_reponse', $this->getResponseDate($response_list[$id_de] ?? null), 'text')
                );
            }
            $recipientIteration->addPart($recipientPart);
        }
        return $recipientIteration;
    }

    private function getResponseDate(?array $response_info): string
    {
        if ($response_info === null || $response_info['has_date_reponse'] !== 1) {
            return self::NOT_DONE;
        }
        return $response_info['date_reponse'];
    }
}
