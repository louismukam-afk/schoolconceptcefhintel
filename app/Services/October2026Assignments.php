<?php namespace gesecole\Services;

use Illuminate\Support\Facades\DB;
use gesecole\FormationSession;

/** Explicit, optional historical import. No monetary values are changed. */
class October2026Assignments {
    const START = '2026-07-01';
    public static function endDate() {
        $end = getenv('CEF_OCTOBER2026_CUTOFF') ?: date('Y-m-d');
        $date = \DateTime::createFromFormat('!Y-m-d', $end);
        if (!$date || $date->format('Y-m-d') !== $end || $end < self::START) { throw new \InvalidArgumentException('Date limite de reprise invalide.'); }
        return $end;
    }
    const YEAR = '2026-2027';

    public static function registrations()
    {
        return DB::table('inscription')->where('date_inscription', '>=', self::START)
            ->where('date_inscription', '<', date('Y-m-d', strtotime(static::endDate().' +1 day')));
    }

    public static function preview()
    {
        return array('du' => self::START, 'au' => static::endDate(), 'annee_cible' => self::YEAR, 'eligibles' => static::registrations()->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(self::YEAR))->count(), 'inscriptions' => static::registrations()->count(),
            'deja_affectees' => static::registrations()->whereNotNull('id_formation_session')->count(),
            'autre_annee' => static::registrations()->where(function($q) {
                $q->whereRaw("REPLACE(annee_scolaire, ' ', '') <> ?", array(self::YEAR))->orWhereNull('annee_scolaire');
            })->count());
    }

    public static function apply()
    {
        return DB::transaction(function() {
            // Freeze the set while linking registrations and their dependent records.
            DB::statement('LOCK TABLE inscription, payement, note IN SHARE ROW EXCLUSIVE MODE');
            $preview = static::preview();

            DB::statement('CREATE TABLE IF NOT EXISTS cef_october_2026_assignment_backup (table_name varchar(30), record_id integer, previous_session integer, assigned_session integer NOT NULL, PRIMARY KEY (table_name, record_id))');
            $session = FormationSession::forYear(self::YEAR)->whereRaw('LOWER(nom) = LOWER(?)', array('Octobre 2026'))->first();
            if (!$session) {
                $session = FormationSession::create(array('annee_scolaire' => self::YEAR,
                    'annee_session' => 2026, 'mois_session' => 10, 'nom' => 'Octobre 2026', 'type_session' => 'Formation'));
            }
            if ((int) $session->mois_session !== 10 || (int) $session->annee_session !== 2026) {
                throw new \RuntimeException('Le nom Octobre 2026 est utilise pour une autre periode.');
            }
            foreach (static::registrations()->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(self::YEAR))->orderBy('id')->get() as $registration) {
                static::assign('inscription', DB::table('inscription')->where('id', $registration->id), $session->id);
                // An explicit registration link takes priority over dates and current selectors.
                static::assign('payement', DB::table('payement')->where('id_inscription', $registration->id), $session->id);
                $unique = DB::table('inscription')->where('id_eleve', $registration->id_eleve)
                    ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(self::YEAR))->count() == 1;
                if (!$unique) { continue; }
                $payments = DB::table('payement')->where('id_eleve', $registration->id_eleve)
                    ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(self::YEAR))
                    ->where(function($q) { $q->whereNull('id_inscription')->orWhere('id_inscription', 0); });
                $notes = DB::table('note')->where('id_eleve', $registration->id_eleve)
                    ->whereRaw("REPLACE(annee_scolaire, ' ', '') = ?", array(self::YEAR))
                    ->where(function($q) use ($registration) { $q->where('id_classe', $registration->id_classe)->orWhereNull('id_classe'); });
                foreach (array('payement' => $payments, 'note' => $notes) as $table => $query) {
                    if ($registration->id_campus === null) { $query->whereNull('id_campus'); }
                    else { $query->where('id_campus', $registration->id_campus); }
                    // Preserve deliberate assignments to other sessions for unlinked data.
                    $query->where(function($q) use ($registration, $session) {
                        $q->whereNull('id_formation_session')->orWhere('id_formation_session', $session->id);
                        if ($registration->id_formation_session) { $q->orWhere('id_formation_session', $registration->id_formation_session); }
                    });
                    static::assign($table, $query, $session->id);
                }
            }
            return $preview;
        });
    }

    private static function assign($table, $query, $sessionId)
    {
        foreach ($query->get() as $row) {
            if ((int) $row->id_formation_session === (int) $sessionId) { continue; }
            if (!DB::table('cef_october_2026_assignment_backup')->where('table_name', $table)->where('record_id', $row->id)->exists()) {
                DB::table('cef_october_2026_assignment_backup')->insert(array('table_name' => $table,
                    'record_id' => $row->id, 'previous_session' => $row->id_formation_session, 'assigned_session' => $sessionId));
            }
            DB::table($table)->where('id', $row->id)->update(array('id_formation_session' => $sessionId));
        }
    }

    public static function rollback()
    {
        DB::transaction(function() {
            foreach (DB::table('cef_october_2026_assignment_backup')->get() as $row) {
                if (!in_array($row->table_name, array('inscription', 'payement', 'note'))) { throw new \RuntimeException('Sauvegarde invalide.'); }
                DB::table($row->table_name)->where('id', $row->record_id)->where('id_formation_session', $row->assigned_session)
                    ->update(array('id_formation_session' => $row->previous_session));
            }
            DB::table('cef_october_2026_assignment_backup')->delete();
        });
    }
}
