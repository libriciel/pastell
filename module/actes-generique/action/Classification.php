<?php

/**
 * @deprecated 5.0.0, use Pastell\Step\Tdt\Acte\ChoiceAction\ClassificationChoiceAction instead
 */
class Classification extends ChoiceActionExecutor
{
    public function go()
    {
        $classif = $this->getRecuperateur()->get('classif');
        $this->getDonneesFormulaire()->setData('classification', $classif);
    }

    public function displayAPI()
    {
        $classificationActes = $this->getClassificationActes();
        return $classificationActes->getAll();
    }

    /**
     * @throws NotFoundException
     */
    public function display()
    {
        $this->setViewParameter('classificationActes', $this->getClassificationActes());
        $this->renderPage(
            'Choix de la classification en matière et sous matière',
            'module/actes/ChoixClassification'
        );
        return true;
    }

    private function getClassificationActes()
    {
        $donneesFormulaire = $this->getConnecteurFactory()->getConnecteurConfigByType($this->id_e, $this->type, 'TdT');
        if (! $donneesFormulaire) {
            throw new Exception("La classification en matière et sous-matière n'est pas disponible");
        }
        $file = $donneesFormulaire->getFilePath('classification_file');
        if (! file_exists($file)) {
            throw new Exception("La classification en matière et sous-matière n'est pas disponible ($file)");
        }
        return new ClassificationActes($donneesFormulaire->getFilePath('classification_file'));
    }
}
