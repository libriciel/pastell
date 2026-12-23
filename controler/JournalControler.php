<?php

use Pastell\Service\Document\DocumentInfoService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Journal\JournalConsultationService;
use Pastell\Service\Journal\JournalExportService;
use Pastell\Service\Journal\JournalProofService;
use Pastell\Service\Menu\MenuGaucheOption;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;

class JournalControler extends PastellControler
{
    private const NB_JOURNAL_AFFICHE = 20;

    /**
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws LastErrorException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $recuperateur = $this->getPostOrGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $id_d = $this->getStringParameter($recuperateur, 'id_d');
        $type = $this->getStringParameter($recuperateur, 'type');

        if ($id_e !== RootEntity::ID_E) {
            $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        }

        if (
            $id_d
            && $this->hasDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE)
            && $this->getJournalConsultationService()->hasEntryForDocument($id_e, $id_d)
        ) {
            $type = (string)$this->getInstance(DocumentInfoService::class)->getType($id_d);
            $this->setViewParameter('type_e_menu', $type);
        }

        $this->setNavigationInfo($id_e, MenuGaucheService::JOURNAL_INDEX);
        $this->setMenuGaucheSelect(MenuGaucheOption::buildUrl(MenuGaucheService::JOURNAL_INDEX, ['type' => $type]));

        if ($id_d || $type) {
            $this->setDocumentMenuGauche($id_e);
        }
    }

    private function getJournalConsultationService(): JournalConsultationService
    {
        return $this->getInstance(JournalConsultationService::class);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function exportAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e', RootEntity::ID_E);
        $type = $this->getStringParameter($recuperateur, 'type');
        $id_d = $this->getStringParameter($recuperateur, 'id_d');
        $id_u = $recuperateur->getInt('id_u');
        $recherche = $this->getStringParameter($recuperateur, 'recherche');
        $date_debut = $this->getStringParameter($recuperateur, 'date_debut') ?: date('Y-m-d');
        $date_fin = $this->getStringParameter($recuperateur, 'date_fin') ?: date('Y-m-d');

        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('id_d', $id_d);
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter('recherche', $recherche);
        $this->setViewParameter('date_debut', $date_debut);
        $this->setViewParameter('date_fin', $date_fin);
        $this->setViewParameter('entite_info', $this->getInstance(EntityInfoService::class)->getInfo($id_e));
        $this->setViewParameter('utilisateur_info', $this->getVisibleUserInfo($id_e, $id_u));
        $this->setViewParameter('document_info', $this->getVisibleDocumentInfo($id_e, $id_d));

        $this->setViewParameter('page_title', 'Journal des événements - Export');
        $this->setViewParameter('template_milieu', 'JournalExport');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function detailAction(): void
    {
        $recuperateur = $this->getGetInfo();
        $id_j = $recuperateur->getInt('id_j');
        $id_e = $recuperateur->getInt('id_e');
        $offset = $recuperateur->getInt('offset');
        $type = $this->getStringParameter($recuperateur, 'type');
        $id_d = $this->getStringParameter($recuperateur, 'id_d');

        $journalConsultationService = $this->getJournalConsultationService();
        $journal_info = $journalConsultationService->getAllInfo($id_j);
        if (!$journal_info) {
            $this->setLastError('Événement introuvable');
            $this->redirect(MenuGaucheOption::buildUrl(
                MenuGaucheService::JOURNAL_INDEX,
                ['id_e' => $id_e, 'type' => $type, 'id_d' => $id_d, 'offset' => $offset]
            ));
        }
        $this->checkDroitFor((int)$journal_info['id_e'], DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $journalProofService = $this->getInstance(JournalProofService::class);
        $preuve_error = $journalProofService->getVerificationError(
            $journal_info['message_horodate'],
            $journal_info['preuve']
        );

        $this->setViewParameter('id_j', $id_j);
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('id_d', $id_d);
        $this->setViewParameter('info', $journalConsultationService->addTypeLabel($journal_info));
        $this->setViewParameter('preuve_txt', $journalProofService->getProofAsText($journal_info['preuve']));
        $this->setViewParameter('preuve_is_ok', $preuve_error === null);
        $this->setViewParameter('preuve_error', $preuve_error);

        $this->setViewParameter('page_title', "Événement numéro $id_j");
        $this->setViewParameter('template_milieu', 'JournalDetail');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function indexAction()
    {
        $recuperateur = $this->getGetInfo();
        $id_e = $recuperateur->getInt('id_e');
        $offset = $recuperateur->getInt('offset');
        $type = $this->getStringParameter($recuperateur, 'type');
        $id_d = $this->getStringParameter($recuperateur, 'id_d');
        $id_u = $recuperateur->getInt('id_u');
        $recherche = $this->getStringParameter($recuperateur, 'recherche');
        $date_debut = $this->getStringParameter($recuperateur, 'date_debut');
        $date_fin = $this->getStringParameter($recuperateur, 'date_fin');

        $id_e_list = $this->getInstance(UtilisateurEntiteService::class)->getEntite(
            $this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_JOURNAL, DroitType::LECTURE)
        );
        if (!$id_e_list) {
            $this->redirect();
        }
        if (!$id_e && count($id_e_list) === 1) {
            $id_e = (int)$id_e_list[0];
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $journalConsultationService = $this->getJournalConsultationService();
        $journal_list = $journalConsultationService->getList(
            $id_e,
            $type,
            $id_d,
            $id_u,
            $offset,
            self::NB_JOURNAL_AFFICHE,
            $recherche,
            $date_debut,
            $date_fin,
            false,
            false
        );
        $entite_info = $this->getInstance(EntityInfoService::class)->getInfo($id_e);

        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('limit', self::NB_JOURNAL_AFFICHE);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('id_d', $id_d);
        $this->setViewParameter('id_u', $id_u);
        $this->setViewParameter('recherche', $recherche);
        $this->setViewParameter('date_debut', $date_debut);
        $this->setViewParameter('date_fin', $date_fin);
        $this->setViewParameter(
            'count',
            $journalConsultationService->countAll($id_e, $type, $id_d, $id_u, $recherche, $date_debut, $date_fin)
        );
        $this->setViewParameter('all', array_map($journalConsultationService->addTypeLabel(...), $journal_list));
        $this->setViewParameter('infoEntite', $entite_info);
        $this->setDroitViewParameter($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $this->setNavigationInfo($id_e, MenuGaucheService::JOURNAL_INDEX);
        $this->setViewParameter('page_title', implode(' - ', array_filter([
            'Journal des événements',
            $entite_info['denomination'] ?? '',
            $type,
            $this->getVisibleDocumentInfo($id_e, $id_d)['titre'] ?? '',
            $this->getVisibleUserInfo($id_e, $id_u)['login'] ?? '',
        ])));
        $this->setViewParameter('template_milieu', 'JournalIndex');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doExportAction()
    {
        $recuperateur = $this->getPostInfo();
        $id_e = $recuperateur->getInt('id_e');
        $type = $this->getStringParameter($recuperateur, 'type');
        $id_d = $this->getStringParameter($recuperateur, 'id_d');
        $id_u = $recuperateur->getInt('id_u');
        $recherche = $this->getStringParameter($recuperateur, 'recherche');
        $date_debut = date_fr_to_iso($this->getStringParameter($recuperateur, 'date_debut'));
        $date_fin = date_fr_to_iso($this->getStringParameter($recuperateur, 'date_fin'));
        $en_tete_colonne = (bool)$recuperateur->get('en_tete_colonne');

        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $csvOutput = new CSVoutput();
        $csvOutput->displayHTTPHeader("pastell-export-journal-$id_e-$id_u-$type-$id_d.csv");
        $this->getInstance(JournalExportService::class)->writeCsv(
            $csvOutput,
            $id_e,
            $type,
            $id_d,
            $id_u,
            $recherche,
            $date_debut,
            $date_fin,
            $en_tete_colonne
        );
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function messageAction()
    {
        $journalEntry = $this->findJournalEntryOrRedirect($this->getGetInfo()->getInt('id_j'));

        header_wrapper('Content-Type: text/plain; charset=utf-8');
        $this->sendAttachment('preuve.txt', $journalEntry->message_horodate);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function preuveAction()
    {
        $journalEntry = $this->findJournalEntryOrRedirect($this->getGetInfo()->getInt('id_j'));

        header_wrapper('Content-Type: application/timestamp-reply');
        header_wrapper('Content-Transfer-Encoding: base64');
        $this->sendAttachment('preuve.tsa', $journalEntry->preuve);
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    private function findJournalEntryOrRedirect(int $id_j): JournalEntry
    {
        $journalEntry = $this->getJournalConsultationService()->getInfo($id_j);
        if ($journalEntry === null) {
            $this->setLastError('Événement introuvable');
            $this->redirect(MenuGaucheService::JOURNAL_INDEX);
        }
        $this->checkDroitFor($journalEntry->id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        return $journalEntry;
    }

    private function sendAttachment(string $file_name, string $content): void
    {
        header_wrapper("Content-disposition: attachment; filename=$file_name");
        header_wrapper('Cache-Control: must-revalidate, post-check=0,pre-check=0');
        header_wrapper('Pragma: public');
        echo $content;
    }

    private function getVisibleDocumentInfo(int $id_e, string $id_d): ?array
    {
        if (!$id_d || !$this->getJournalConsultationService()->hasEntryForDocument($id_e, $id_d)) {
            return null;
        }
        return $this->getInstance(DocumentInfoService::class)->getInfo($id_d);
    }

    private function getVisibleUserInfo(int $id_e, int $id_u): ?array
    {
        if (!$id_u || !$this->getJournalConsultationService()->hasEntryForUser($id_e, $id_u)) {
            return null;
        }
        return $this->getInstance(UserInfoService::class)->getInfo($id_u);
    }

    private function getStringParameter(Recuperateur $recuperateur, string $name): string
    {
        $value = $recuperateur->get($name);
        return is_string($value) ? $value : '';
    }
}
