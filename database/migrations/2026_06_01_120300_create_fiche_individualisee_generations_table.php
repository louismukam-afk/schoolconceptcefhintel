<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class CreateFicheIndividualiseeGenerationsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fiche_individualisee_generations')) {
            Schema::create('fiche_individualisee_generations', function (Blueprint $table) {
                $table->increments('id');
                $table->string('annee_academique');
                $table->integer('id_niveau')->nullable()->index();
                $table->integer('id_classe')->index();
                $table->integer('id_cycle')->index();
                $table->integer('id_nniveau')->index();
                $table->integer('sequence')->index();
                $table->date('periode_debut')->nullable();
                $table->date('periode_fin')->nullable();
                $table->integer('nb_fiches')->default(0);
                $table->string('hash_generation', 64)->index();
                $table->longText('contenu');
                $table->integer('id_creator')->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fiche_individualisee_generations');
    }
}
