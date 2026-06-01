<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class CreateOperationLogsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('operation_logs')) {
            Schema::create('operation_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('id_user')->nullable();
                $table->string('user_name')->nullable();
                $table->string('operation_type')->nullable();
                $table->string('method', 10)->nullable();
                $table->string('request_url')->nullable();
                $table->string('route_uri')->nullable();
                $table->string('route_name')->nullable();
                $table->string('controller_action')->nullable();
                $table->string('permission_action')->nullable();
                $table->integer('status_code')->nullable();
                $table->string('ip_address')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('operation_logs');
    }
}
