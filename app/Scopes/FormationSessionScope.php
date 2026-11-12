<?php namespace gesecole\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ScopeInterface;
use gesecole\Services\FormationSessionContext;

class FormationSessionScope implements ScopeInterface {
    public function apply(Builder $builder, Model $model)
    {
        $id = FormationSessionContext::selectedId();
        if ($id) {
            $builder->whereRaw('/* formation-session */ '.$model->getTable().'.id_formation_session = '.$id);
        }
    }

    public function remove(Builder $builder, Model $model)
    {
        $query = $builder->getQuery();
        $query->wheres = array_values(array_filter((array) $query->wheres, function($where) {
            return !isset($where['sql']) || strpos($where['sql'], '/* formation-session */ ') !== 0;
        }));
    }
}
