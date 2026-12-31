<?php

/**
 * @var Gabarit $this
 * @var array $global_connecteur_list
 * @var int $id_e
 */
?>
<div class="box">

<table class="table table-striped">
        <tr>
                <th class="w200">Type de connecteur</th>
                <th class="w200">Connecteur</th>
                <th>&nbsp;</th>
        </tr>
<?php
$i = 0;

foreach ($global_connecteur_list as $connecteur_type => $connecteur_info) :
    ?>
    <tr>
        <td><?php echo $connecteur_type;?></td>
        <td>
            <?php if ($connecteur_info) : ?>
            <a href='<?php $this->url("Connecteur/edition?id_ce={$connecteur_info['id_ce']}") ?>'><?php hecho($connecteur_info['libelle']) ?></a>
                &nbsp;(<?php hecho($connecteur_info['id_connecteur']) ?>)
            <?php else :?>
            AUCUN
            <?php endif;?>  
        </td>
        <td>
            <a class='btn btn-primary' href='<?php $this->url("Flux/edition?id_e={$id_e}&type={$connecteur_type}"); ?>'><i class="fa fa-link"></i>&nbsp; Associer</a>
        </td>
    </tr>
<?php endforeach;?>

</table>
</div>