<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class AddDesinscrireToInscriptionTable extends Migration
{
    public function up()
    {
        Schema::table('inscription', function (Blueprint $table) {
            if (!Schema::hasColumn('inscription', 'desinscrire')) {
                $table->integer('desinscrire')->default(0);
            }
        });
    }

    public function down()
    {
        Schema::table('inscription', function (Blueprint $table) {
            if (Schema::hasColumn('inscription', 'desinscrire')) {
                $table->dropColumn('desinscrire');
            }
        });
    }
}