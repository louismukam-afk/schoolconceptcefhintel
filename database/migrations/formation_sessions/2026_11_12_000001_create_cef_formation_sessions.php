<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateCefFormationSessions extends Migration {
    public function up()
    {
        if (!Schema::hasTable('formation_sessions')) {
            Schema::create('formation_sessions', function(Blueprint $table) {
                $table->increments('id');
                $table->string('annee_scolaire', 9);
                $table->integer('annee_session');
                $table->integer('mois_session');
                $table->timestamps();
                $table->unique(array('annee_scolaire', 'annee_session', 'mois_session'), 'cef_formation_session_unique');
            });
        }
        foreach (array('inscription', 'payement', 'note') as $tableName) {
            if (!Schema::hasColumn($tableName, 'id_formation_session')) {
                Schema::table($tableName, function(Blueprint $table) { $table->integer('id_formation_session')->nullable()->index(); });
            }
        }
        $lastYear = (int) date('Y');
        foreach (DB::table('inscription')->distinct()->lists('annee_scolaire') as $year) {
            try { $year = \gesecole\FormationSession::normalizeYear($year); }
            catch (\InvalidArgumentException $e) { continue; }
            $lastYear = max($lastYear, (int) substr($year, 0, 4));
        }
        for ($year = 2017; $year <= $lastYear; $year++) {
            \gesecole\FormationSession::ensureDefaults($year.'-'.($year + 1));
        }
        // Keep ambiguous historical assignments empty; management provides manual attachment.
    }

    public function down()
    {
        // Historical session assignments must not be discarded by an automatic rollback.
    }
}
