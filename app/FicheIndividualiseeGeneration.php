<?php namespace gesecole;

use Illuminate\Database\Eloquent\Model;

class FicheIndividualiseeGeneration extends Model
{
    protected $table = 'fiche_individualisee_generations';

    protected $fillable = [
        'annee_academique',
        'id_niveau',
        'id_classe',
        'id_cycle',
        'id_nniveau',
        'sequence',
        'periode_debut',
        'periode_fin',
        'nb_fiches',
        'hash_generation',
        'contenu',
        'id_creator',
    ];
}
