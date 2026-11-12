<?php namespace gesecole\Services;

use gesecole\FormationSession;
use Illuminate\Support\Facades\Schema;

class FormationSessionContext {
    public static function selectedId($year = null)
    {
        $id = session('formation_session_id');
        if (!$id) { return null; }
        if (!Schema::hasTable('formation_sessions')) { return null; }
        $year = $year === null ? session('year') : $year;
        try { $year = FormationSession::normalizeYear($year); }
        catch (\InvalidArgumentException $e) { return null; }
        return FormationSession::where('annee_scolaire', '=', $year)->where('id', '=', $id)->exists() ? (int) $id : null;
    }

    public static function sql($column, $year = null)
    {
        if (!preg_match('/^(?:[a-zA-Z_][a-zA-Z0-9_]*\.)?id_formation_session$/', $column)) {
            throw new \InvalidArgumentException('Invalid formation session column');
        }
        $id = static::selectedId($year);
        return $id ? $column.' = '.$id : '1=1';
    }

    // Preserve legacy reports using raw SQL, including comma joins and subqueries.
    public static function filterSelectSql($sql)
    {
        $id = static::selectedId();
        if (!$id) { return $sql; }
        // Comma joins use inscription/payement; a SELECT list may itself contain a "note" column.
        $alias = '(\s+(?:AS\s+)?(?!(?:WHERE|JOIN|LEFT|RIGHT|INNER|OUTER|ON|GROUP|ORDER|LIMIT|HAVING|UNION|AND|OR)\b)[a-zA-Z_][a-zA-Z0-9_]*)?';
        return preg_replace_callback('/(\b(?:FROM|JOIN)\s+)(inscription|payement|note)\b(?!\s*\.)'.$alias.'|(,\s*)(inscription|payement)\b(?!\s*\.)'.$alias.'/i', function($match) use ($id) {
            $table = !empty($match[2]) ? $match[2] : $match[5];
            $prefix = !empty($match[1]) ? $match[1] : $match[4];
            $suffix = !empty($match[2]) ? (isset($match[3]) ? $match[3] : '') : (isset($match[6]) ? $match[6] : '');
            return $prefix.'(SELECT * FROM '.$table.' WHERE id_formation_session = '.$id.')'.($suffix ? $suffix : ' '.$table);
        }, $sql);
    }
}
