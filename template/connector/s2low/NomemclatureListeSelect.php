<?php

/**
 * @var Gabarit $this
 * @var int $id_ce
 * @var array $classifCDG
 * @var string $field
 */
?>
<a class='btn btn-link' href='<?php $this->url("Connecteur/editionModif?id_ce=$id_ce") ?>'><i class="fa fa-arrow-left"></i>&nbsp;Retour à la définition du connecteur</a>

<div class="box">
<h2>Choix de la nomenclature CDG</h2>

<form action='Connecteur/doExternalData' method='post'>
<?php $this->displayCSRFInput(); ?>
<input type='hidden' name='id_ce' value='<?php hecho($id_ce); ?>'/>
<input type='hidden' name='field' value='<?php hecho($field); ?>'/>
<table class='table table-striped'>
    <?php
    foreach ($classifCDG as $i => $info) : ?>
        <tr>
            <td class="w30">        
            <button type='submit' class='btn btn-link p-0' name='nomemclature_file' value='<?php hecho($info); ?>'><?php hecho($info); ?></button>
            </td>       
        </tr>
    <?php endforeach;?>
    <tr>
        <td class="w30">        
            <button type='submit' class='btn btn-link p-0' name='nomemclature_file' value=''>Supprimer le fichier</button>
        </td>
    </tr>
</table>
</form>

</div>