<?php namespace gesecole\Traits;

use gesecole\Scopes\FormationSessionScope;
use gesecole\Services\FormationSessionContext;

trait HasFormationSession {
    public static function bootHasFormationSession()
    {
        static::addGlobalScope(new FormationSessionScope());
        static::creating(function($model) {
            $year = isset($model->annee_scolaire) ? $model->annee_scolaire : session('year');
            $id = FormationSessionContext::selectedId($year);
            if ($id && !$model->id_formation_session) {
                $model->id_formation_session = $id;
            }
        });
    }

    public function formationSession()
    {
        return $this->belongsTo(\gesecole\FormationSession::class, 'id_formation_session');
    }
}
