<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTutelleDocumentModel extends Migration {
    public function up()
    {
        if (!Schema::hasColumn('tutelles_academiques', 'modele_documents')) {
            Schema::table('tutelles_academiques', function(Blueprint $table) {
                $table->string('modele_documents', 30)->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('tutelles_academiques', function(Blueprint $table) {
            $table->dropColumn('modele_documents');
        });
    }
}
