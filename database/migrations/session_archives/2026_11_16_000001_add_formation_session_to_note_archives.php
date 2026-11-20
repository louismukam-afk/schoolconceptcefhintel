<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFormationSessionToNoteArchives extends Migration {
    public function up() {
        foreach (array('releve_note_generations', 'pv_generations') as $name) {
            if (Schema::hasTable($name) && !Schema::hasColumn($name, 'id_formation_session')) {
                Schema::table($name, function(Blueprint $table) { $table->integer('id_formation_session')->nullable()->index(); });
            }
        }
    }
    public function down() { /* Keep historical assignments. */ }
}
