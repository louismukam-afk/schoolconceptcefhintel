<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class CreateActionRoutesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('action_routes')) {
            Schema::create('action_routes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('method', 20);
                $table->string('uri');
                $table->string('route_name')->nullable();
                $table->string('controller_action')->nullable();
                $table->string('permission_action')->nullable();
                $table->string('operation_type')->nullable();
                $table->integer('active')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('action_routes');
    }
}
