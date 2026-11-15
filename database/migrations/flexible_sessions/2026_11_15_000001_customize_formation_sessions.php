<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class CustomizeFormationSessions extends Migration {
    public function up() {
        if (!Schema::hasColumn('formation_sessions', 'nom')) {
            DB::statement('ALTER TABLE formation_sessions ADD COLUMN nom varchar(150), ADD COLUMN type_session varchar(100)');
        }
        foreach (DB::table('formation_sessions')->whereNull('nom')->get() as $s) {
            $months = \gesecole\FormationSession::months();
            DB::table('formation_sessions')->where('id', $s->id)->update(array('nom' => $months[$s->mois_session].' '.$s->annee_session));
        }
        DB::statement('ALTER TABLE formation_sessions DROP CONSTRAINT IF EXISTS cef_formation_session_unique');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS cef_formation_session_name_unique ON formation_sessions (annee_scolaire, lower(nom))');
    }
    public function down() { /* Preserve names and assignments. */ }
}
