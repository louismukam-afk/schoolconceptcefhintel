<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class AddSessionToFinancialMovements extends Migration {
    public function up() {
        if (!Schema::hasColumn('mouvements_financiers', 'id_formation_session')) {
            Schema::table('mouvements_financiers', function(Blueprint $table) { $table->integer('id_formation_session')->nullable()->index(); });
        }
    }
    public function down() { /* Preserve accounting history. */ }
}
