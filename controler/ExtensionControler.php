<?php

use Pastell\Service\Droit\DroitService;
use Pastell\Service\Droit\DroitType;
use Pastell\Service\Entite\RootEntity;
use Pastell\Service\Extension\ExtensionEditionService;
use Pastell\Service\Extension\ExtensionInfoService;
use Pastell\Service\Help\HelpContentService;
use Pastell\Service\Menu\MenuGaucheService;

class ExtensionControler extends PastellControler
{
    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);
        $this->setViewParameter('menu', $this->getInstance(MenuGaucheService::class)->getConfigurationMenu());
        $this->setMenuGaucheSelect(MenuGaucheService::EXTENSION_INDEX);
        $this->setViewParameter('dont_display_breacrumbs', true);
    }

    private function getExtensionInfoService(): ExtensionInfoService
    {
        return $this->getInstance(ExtensionInfoService::class);
    }

    private function getExtensionEditionService(): ExtensionEditionService
    {
        return $this->getInstance(ExtensionEditionService::class);
    }

    /**
     * @throws NotFoundException
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws Exception
     */
    public function indexAction()
    {
        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);

        $this->getInstance(ExtensionsGraphique::class)->creerGraphe();

        $this->setViewParameter('all_extensions', $this->getExtensionInfoService()->getAll());
        $this->setViewParameter('pastell_manifest', $this->getManifestFactory()->getPastellManifest()->getInfo());
        if ($this->hasDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION)) {
            $this->setViewParameter('nouveau_bouton_url', ['Ajouter' => 'Extension/edition']);
        }

        $this->setViewParameter('page_title', 'Extensions');
        $this->setViewParameter('template_milieu', 'ExtensionIndex');
        $this->renderDefault();
    }

    /**
     * @deprecated 4.1.27 Use ExtensionInfoService::getAll() instead
     */
    public function extensionList()
    {
        $result = $this->apiGet("/extension");
        return $result['result'];
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function detailAction()
    {
        $id_extension = $this->getGetInfo()->getInt('id_extension');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);

        try {
            $extension_info = $this->getExtensionInfoService()->getInfoWithDescriptions($id_extension);
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/Extension/index');
        }

        $this->setViewParameter('extension_info', $extension_info);

        $this->setViewParameter('page_title', "Extension « {$extension_info['nom']} »");
        $this->setViewParameter('template_milieu', 'ExtensionDetail');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     * @throws NotFoundException
     */
    public function changelogAction()
    {
        $id_extension = $this->getGetInfo()->getInt('id_extension');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::LECTURE);

        try {
            $extension_info = $this->getExtensionInfoService()->getInfo($id_extension);
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
            $this->redirect('/Extension/index');
        }

        $this->setViewParameter(
            'changelog',
            $this->getInstance(HelpContentService::class)->getExtensionChangelog($extension_info['path'])
        );

        $this->setViewParameter(
            'page_title',
            "Journal des modifications (CHANGELOG) de l'extension « {$extension_info['nom']} » "
        );
        $this->setViewParameter('template_milieu', 'SystemChangelog');
        $this->renderDefault();
    }

    /**
     * @throws LastMessageException
     * @throws LastErrorException
     * @throws NotFoundException
     */
    public function editionAction()
    {
        $id_extension = $this->getGetInfo()->getInt('id_extension');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        $extension_info = ['id_e' => 0, 'path' => ''];
        $page_title = "Ajout d'une extension";
        if ($id_extension) {
            try {
                $extension_info = $this->getExtensionInfoService()->getInfo($id_extension);
            } catch (Exception $e) {
                $this->setLastError($e->getMessage());
                $this->redirect('/Extension/index');
            }
            $page_title = "Modification de l'emplacement d'une extension";
        }

        $this->setViewParameter('extension_info', $extension_info);

        $this->setViewParameter('page_title', $page_title);
        $this->setViewParameter('template_milieu', 'ExtensionEdition');
        $this->renderDefault();
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function doEditionAction()
    {
        $id_extension = $this->getPostInfo()->getInt('id_extension');
        $path = (string)$this->getPostInfo()->get('path');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        try {
            if ($id_extension) {
                $this->getExtensionEditionService()->update($id_extension, $path);
            } else {
                $this->getExtensionEditionService()->create($path);
            }
            $this->setLastMessage('Extension éditée');
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
        }
        $this->redirect('/Extension/index');
    }

    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function deleteAction()
    {
        $id_extension = $this->getPostInfo()->getInt('id_extension');

        $this->checkDroitFor(RootEntity::ID_E, DroitService::DROIT_SYSTEM, DroitType::EDITION);

        try {
            $this->getExtensionEditionService()->delete($id_extension);
            $this->setLastMessage('Extension supprimée');
        } catch (Exception $e) {
            $this->setLastError($e->getMessage());
        }
        $this->redirect('/Extension/index');
    }

    public function graphiqueAction()
    {
        $graphique_path = $this->getInstance(ExtensionsGraphique::class)->getGraphiquePath();
        if (file_exists($graphique_path)) {
            header('Content-type: image/jpeg');
            readfile($graphique_path);
            return;
        }
        header('Content-type: image/png');
        readfile(__DIR__ . '/../web/img/commun/logo_pastell.png');
    }
}
