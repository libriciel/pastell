<?php

use Pastell\Service\Document\DocumentInfoService;
use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\EntityInfoService;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Journal\JournalConsultationService;
use Pastell\Service\Journal\JournalExportService;
use Pastell\Service\Menu\MenuGaucheOption;
use Pastell\Service\Menu\MenuGaucheService;
use Pastell\Service\Utilisateur\UserInfoService;
use Pastell\Service\Utilisateur\UtilisateurEntiteService;

class JournalControler extends PastellControler
{
    /**
     * @throws LastMessageException
     * @throws NotFoundException
     * @throws LastErrorException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $id_e = $this->getPostOrGetInfo()->getInt('id_e');
        $id_d = $this->getPostOrGetInfo()->get('id_d');
        $type = $this->getPostOrGetInfo()->get('type');


        if ($id_d) {
            $document_info = $this->getInstance(DocumentInfoService::class)->getInfo((string)$id_d);
            $type = $document_info['type'];
            $this->setViewParameter('type_e_menu', $type);
        }


        $this->setNavigationInfo($id_e, "Journal/index?type=$type");
        $this->setMenuGaucheSelect(MenuGaucheOption::buildUrl(MenuGaucheService::JOURNAL_INDEX, ['type' => $type]));

        if ($id_d || $type) {
            $this->setDocumentMenuGauche($id_e);
        }
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function exportAction()
    {

        $recuperateur = new Recuperateur($_REQUEST);
        $id_e = $recuperateur->getInt('id_e', RootEntity::ID_E);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('type', $recuperateur->get('type'));
        $this->setViewParameter('id_d', $recuperateur->get('id_d'));
        $this->setViewParameter('id_u', $recuperateur->get('id_u'));

        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $this->setViewParameter('entite_info', $this->getInstance(EntityInfoService::class)->getInfo((int)$this->getViewParameterByKey('id_e')));
        $this->setViewParameter('utilisateur_info', $this->getInstance(UserInfoService::class)->getInfo((int)$this->getViewParameterByKey('id_u')));
        $this->setViewParameter('document_info', $this->getInstance(DocumentInfoService::class)->getInfo((string)$this->getViewParameterByKey('id_d')));


        $this->setViewParameter('recherche', $recuperateur->get('recherche'));
        $this->setViewParameter('date_debut', $recuperateur->get('date_debut', date("Y-m-d")));
        $this->setViewParameter('date_fin', $recuperateur->get('date_fin', date("Y-m-d")));

        $this->setViewParameter('page_title', "Journal des événements - Export");
        $this->setViewParameter('template_milieu', "JournalExport");
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function detailAction(): void
    {
        $recuperateur = new Recuperateur($_GET);
        $id_j = $recuperateur->getInt('id_j');
        $id_e = $recuperateur->getInt('id_e');
        $offset = $recuperateur->getInt('offset');
        $type = $recuperateur->get('type');
        $id_d = $recuperateur->get('id_d');

        $this->setViewParameter('id_j', $id_j);
        $this->setViewParameter('offset', $offset);
        $this->setViewParameter('id_e', $id_e);
        $this->setViewParameter('type', $type);
        $this->setViewParameter('id_d', $id_d);

        $journalConsultationService = $this->getInstance(JournalConsultationService::class);
        $info = $journalConsultationService->getAllInfo($id_j);
        if (!$info) {
            $this->setLastError("Événement introuvable");
            $this->redirect("Journal/index?id_e={$id_e}&type={$type}&id_d={$id_d}&offset={$offset}");
        }
        $info['type_string'] = $journalConsultationService->getTypeAsString($info['type']);
        $this->setViewParameter('info', $info);
        $this->checkDroitFor($info['id_e'], DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        /** @var OpensslTSWrapper $opensslTSWrapper */
        $opensslTSWrapper = $this->getInstance(OpensslTSWrapper::class);

        $this->setViewParameter('preuve_txt', $opensslTSWrapper->getTimestampReplyString($this->getViewParameterByKey('info')['preuve']));

        $horodateur = $this->getConnecteurFactory()->getGlobalConnecteur('horodateur');
        if ($horodateur) {
            /** @var HorodateurPastell $horodateur */
            try {
                    $horodateur->verify($this->getViewParameterByKey('info')['message_horodate'], $this->getViewParameterByKey('info')['preuve']);
                    $this->setViewParameter('preuve_is_ok', true);
            } catch (Exception $e) {
                $this->setViewParameter('preuve_is_ok', false);
                $this->setViewParameter('preuve_error', $e->getMessage());
            }
            if ($this->getViewParameterByKey('preuve_is_ok') == false) {
                try {
                    //OK, c'est pas terrible, mais ca permet d'éviter la gestiond d'une constante supplémentaire
                    //pour noter la position du journal au moment de la bascule iso-8859-1 => utf-8
                    $horodateur->verify(mb_convert_encoding($this->getViewParameterByKey('info')['message_horodate'], 'ISO-8859-1'), $this->getViewParameterByKey('info')['preuve']);
                    $this->setViewParameter('preuve_is_ok', true);
                } catch (Exception $e) {
                    $this->setViewParameter('preuve_is_ok', false);
                    $this->setViewParameter('preuve_error', $e->getMessage());
                }
            }
        } else {
            $this->setViewParameter('preuve_is_ok', false);
            $this->setViewParameter('preuve_error', "Aucun horodateur n'est configuré");
        }

        $this->setViewParameter('page_title', "Événement numéro {$this->getViewParameterByKey('id_j')}");
        $this->setViewParameter('template_milieu', "JournalDetail");
        $this->renderDefault();
    }

    /**
     * @throws UnrecoverableException
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function indexAction()
    {
        $recuperateur = new Recuperateur($_GET);
        $id_e = $recuperateur->getInt('id_e', 0);
        $this->setViewParameter('offset', $recuperateur->getInt('offset', 0));
        $this->setViewParameter('type', $recuperateur->get('type'));
        $this->setViewParameter('id_d', $recuperateur->get('id_d'));
        $this->setViewParameter('id_u', $recuperateur->getInt('id_u'));
        $this->setViewParameter('recherche', $recuperateur->get('recherche'));
        $this->setViewParameter('date_debut', $recuperateur->get('date_debut'));
        $this->setViewParameter('date_fin', $recuperateur->get('date_fin'));

        $liste_collectivite = $this->getInstance(UtilisateurEntiteService::class)->getEntite(
            $this->getId_u(),
            DroitService::getDroitFor(DroitService::DROIT_JOURNAL, DroitType::LECTURE)
        );

        if (! $liste_collectivite) {
            header('Location: ' . $this->getSiteBase());
            exit;
        }

        if (! $id_e && (count($liste_collectivite) == 1)) {
            $id_e = $liste_collectivite[0];
        }
        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        $this->setViewParameter('id_e', $id_e);

        $infoEntite = $this->getInstance(EntityInfoService::class)->getInfo((int)$this->getViewParameterByKey('id_e'));


        $journalConsultationService = $this->getInstance(JournalConsultationService::class);
        $this->setViewParameter('count', $journalConsultationService->countAll(
            $this->getViewParameterByKey('id_e'),
            $this->getViewParameterByKey('type'),
            $this->getViewParameterByKey('id_d'),
            $this->getViewParameterByKey('id_u'),
            $this->getViewParameterByKey('recherche'),
            $this->getViewParameterByKey('date_debut'),
            $this->getViewParameterByKey('date_fin')
        ));

        $page_title = "Journal des événements";
        if ($this->getViewParameterByKey('id_e')) {
            $page_title .= " - " . $infoEntite['denomination'];
        }
        if ($this->getViewParameterByKey('type')) {
            $page_title .= " - " . $this->getViewParameterByKey('type');
        }
        if ($this->getViewParameterByKey('id_d')) {
            $documentInfo = $this->getInstance(DocumentInfoService::class)->getInfo((string)$this->getViewParameterByKey('id_d'));
            $page_title .= " - " . $documentInfo['titre'];
        }

        if ($this->getViewParameterByKey('id_u')) {
            $id_u = $this->getViewParameterByKey('id_u');
            $infoUtilisateur = $this->getInstance(UserInfoService::class)->getInfo((int)$id_u);
            $page_title .= ' - ' . $infoUtilisateur['login'];
        }

        $this->setViewParameter('limit', 20);
        $all = $journalConsultationService->getList(
            $this->getViewParameterByKey('id_e'),
            $this->getViewParameterByKey('type'),
            $this->getViewParameterByKey('id_d'),
            $this->getViewParameterByKey('id_u'),
            $this->getViewParameterByKey('offset'),
            $this->getViewParameterByKey('limit'),
            $this->getViewParameterByKey('recherche'),
            $this->getViewParameterByKey('date_debut'),
            $this->getViewParameterByKey('date_fin'),
            false,
            false,
        );
        foreach ($all as &$ligne) {
            $ligne['type_string'] = $journalConsultationService->getTypeAsString($ligne['type']);
        }
        unset($ligne);
        $this->setViewParameter('all', $all);
        $this->setViewParameter('liste_collectivite', $liste_collectivite);

        $this->setNavigationInfo($id_e, "Journal/index?a=a");

        $this->setDroitViewParameter($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);
        $this->setViewParameter('infoEntite', $infoEntite);
        $this->setViewParameter('page_title', $page_title);
        $this->setViewParameter('template_milieu', "JournalIndex");
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function doExportAction()
    {
        $recuperateur = new Recuperateur($_REQUEST);
        $id_e = $recuperateur->getInt('id_e', 0);
        $type = $recuperateur->get('type');
        $id_d = $recuperateur->get('id_d');
        $id_u = $recuperateur->getInt('id_u');
        $recherche = $recuperateur->get('recherche');
        $date_debut = $recuperateur->get('date_debut');
        $date_fin = $recuperateur->get('date_fin');
        $en_tete_colonne = $recuperateur->get('en_tete_colonne');

        $this->checkDroitFor($id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        $date_debut = date_fr_to_iso($date_debut);
        $date_fin = date_fr_to_iso($date_fin);

        $CSVoutput = new CSVoutput();
        $CSVoutput->displayHTTPHeader("pastell-export-journal-$id_e-$id_u-$type-$id_d.csv");

        $CSVoutput->begin();
        if ($en_tete_colonne) {
            $headers = [
                'id_journal', 'type', 'id_entite', 'id_utilisateur', 'id_document', 'action', 'message', 'date',
                'horodatage', 'message_horodate', 'type_document', 'numero_acte', 'collectivite_libelle',
                'utilisateur_nom', 'utilisateur_prenom', 'collectivite_siren'
            ];
            $CSVoutput->displayLine($headers);
        }
        foreach (
            $this->getInstance(JournalExportService::class)->streamRows(
                $id_e,
                $type,
                $id_d,
                $id_u,
                $recherche,
                $date_debut,
                $date_fin
            ) as $data
        ) {
            $CSVoutput->displayLine($data);
        }
        $CSVoutput->end();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function messageAction()
    {
        $recuperateur = new Recuperateur($_GET);

        $id_j = $recuperateur->getInt('id_j');

        $info  = $this->getInstance(JournalConsultationService::class)->getInfo($id_j);
        if ($info === null) {
            $this->setLastError('Événement introuvable');
            $this->redirect('Journal/index');
        }

        $this->checkDroitFor($info->id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);


        header("Content-Type: text/plain; charset=utf-8");
        header("Content-disposition: attachment; filename=preuve.txt");
        header("Cache-Control: must-revalidate, post-check=0,pre-check=0");
        header("Pragma: public");

        echo $info->message_horodate;
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     */
    public function preuveAction()
    {

        $recuperateur = new Recuperateur($_GET);

        $id_j = $recuperateur->getInt('id_j');

        $info  = $this->getInstance(JournalConsultationService::class)->getInfo($id_j);
        if ($info === null) {
            $this->setLastError('Événement introuvable');
            $this->redirect('Journal/index');
        }

        $this->checkDroitFor($info->id_e, DroitService::DROIT_JOURNAL, DroitType::LECTURE);

        header("Content-Type: application/timestamp-reply");
        header("Content-Transfer-Encoding: base64");
        header("Content-disposition: attachment; filename=preuve.tsa");

        header("Cache-Control: must-revalidate, post-check=0,pre-check=0");
        header("Pragma: public");


        echo $info->preuve;
    }
}
