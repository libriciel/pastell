<?php

/**
 * @var Gabarit $this
 * @var ClassificationActes $classificationActes
 * @var int $id_e
 * @var string $id_d
 * @var int $page
 * @var string $field
 */
?>
<div class="box">
<h2>Classification</h2>
Veuillez sélectionner une classification : 
<form action='Document/doExternalData' method='post'>
    <?php $this->displayCSRFInput(); ?>
    <input type='hidden' name='id_e' value='<?php hecho($id_e); ?>'/>
    <input type='hidden' name='id_d' value='<?php hecho($id_d); ?>'/>
    <input type='hidden' name='page' value='<?php hecho($page); ?>'/>
    <input type='hidden' name='field' value='<?php hecho($field); ?>'/>
    <?php $classificationActes->affiche(); ?>
</form>
</div>
