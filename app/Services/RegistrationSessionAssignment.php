<?php namespace gesecole\Services;
use Illuminate\Support\Facades\DB;
use gesecole\FormationSession;

class RegistrationSessionAssignment {
    public static function move($registrationId, $sessionId) {
        DB::transaction(function() use ($registrationId, $sessionId) {
            $row = DB::table('inscription')->where('id', $registrationId)->lockForUpdate()->first();
            if (!$row) { abort(404); }
            if ((int) $row->id_formation_session === (int) $sessionId) { return; }
            $target = FormationSession::forYear($row->annee_scolaire)->where('id', $sessionId)->first();
            if (!$target) { abort(422, 'Session incompatible avec l annee academique.'); }
            $duplicates = DB::table('inscription')->where('id_eleve', $row->id_eleve)
                ->where('annee_scolaire', $row->annee_scolaire)->where('id_campus', $row->id_campus)
                ->where('id_formation_session', $sessionId)->where('id', '<>', $row->id)->exists();
            if ($duplicates) { abort(409, 'Cet etudiant est deja inscrit dans cette session.'); }
            DB::table('inscription')->where('id', $row->id)->update(array('id_formation_session' => $sessionId));
            DB::table('payement')->where('id_inscription', $row->id)->update(array('id_formation_session' => $sessionId));
            $unique = DB::table('inscription')->where('id_eleve', $row->id_eleve)
                ->where('annee_scolaire', $row->annee_scolaire)->count() == 1;
            if ($unique) {
                $notes = DB::table('note')->where('id_eleve', $row->id_eleve)
                    ->where('annee_scolaire', $row->annee_scolaire)->where('id_campus', $row->id_campus)
                    ->where(function($q) use ($row) { $q->where('id_classe', $row->id_classe)->orWhereNull('id_classe'); });
                $payments = DB::table('payement')->where('id_eleve', $row->id_eleve)
                    ->where('annee_scolaire', $row->annee_scolaire)->where('id_campus', $row->id_campus)
                    ->where(function($q) { $q->whereNull('id_inscription')->orWhere('id_inscription', 0); });
                foreach (array('note' => $notes, 'payement' => $payments) as $table => $query) {
                    $query->where(function($q) use ($row) {
                        $q->whereNull('id_formation_session');
                        if ($row->id_formation_session) { $q->orWhere('id_formation_session', $row->id_formation_session); }
                    })->update(array('id_formation_session' => $sessionId));
                }
            }
        });
    }
}
