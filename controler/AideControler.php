<?php

use Pastell\Service\Help\HelpContentService;
use Pastell\Service\Pack\PackService;

class AideControler extends PastellControler
{
    /**
     * @throws LastErrorException
     * @throws LastMessageException
     */
    public function _beforeAction()
    {
        parent::_beforeAction();
        $this->setViewParameter('pages_without_left_menu', true);
        $this->setViewParameter('dont_display_breacrumbs', true);
    }

    /**
     * @throws NotFoundException
     */
    public function RGPDAction()
    {
        $this->setViewParameter('rgpd_content', $this->getHelpContentService()->getRgpdContent());

        $this->setViewParameter('page_title', 'RGPD');
        $this->setViewParameter('template_milieu', 'AideRGPD');
        $this->renderDefault();
    }

    /**
     * @throws NotFoundException
     */
    public function AProposAction()
    {
        $this->setViewParameter('changelog', $this->getHelpContentService()->getPastellChangelog());
        $this->setViewParameter('listPack', $this->getInstance(PackService::class)->getListPack());

        $this->setViewParameter('page_title', 'À propos');
        $this->setViewParameter('template_milieu', 'AideAPropos');
        $this->renderDefault();
    }

    private function getHelpContentService(): HelpContentService
    {
        return $this->getInstance(HelpContentService::class);
    }
}
