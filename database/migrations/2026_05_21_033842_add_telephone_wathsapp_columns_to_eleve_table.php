<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class AddTelephoneWathsappColumnsToEleveTable extends Migration
{
    public function up()
    {
        Schema::table('eleve', function (Blueprint $table) {

            if (!Schema::hasColumn('eleve', 'telephone_wathsapp_eleve')) {
                $table->string('telephone_wathsapp_eleve', 50)->nullable();
            }

            if (!Schema::hasColumn('eleve', 'telephone_wathsapp_pere')) {
                $table->string('telephone_wathsapp_pere', 50)->nullable();
            }

            if (!Schema::hasColumn('eleve', 'telephone_wathsapp_mere')) {
                $table->string('telephone_wathsapp_mere', 50)->nullable();
            }

            if (!Schema::hasColumn('eleve', 'telephone_wathsapp_tuteur')) {
                $table->string('telephone_wathsapp_tuteur', 50)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('eleve', function (Blueprint $table) {

            if (Schema::hasColumn('eleve', 'telephone_wathsapp_eleve')) {
                $table->dropColumn('telephone_wathsapp_eleve');
            }

            if (Schema::hasColumn('eleve', 'telephone_wathsapp_pere')) {
                $table->dropColumn('telephone_wathsapp_pere');
            }

            if (Schema::hasColumn('eleve', 'telephone_wathsapp_mere')) {
                $table->dropColumn('telephone_wathsapp_mere');
            }

            if (Schema::hasColumn('eleve', 'telephone_wathsapp_tuteur')) {
                $table->dropColumn('telephone_wathsapp_tuteur');
            }
        });
    }
}