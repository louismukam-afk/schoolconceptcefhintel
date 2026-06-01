<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

class AddRequestUrlToOperationLogsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('operation_logs') && !Schema::hasColumn('operation_logs', 'request_url')) {
            Schema::table('operation_logs', function (Blueprint $table) {
                $table->string('request_url')->nullable()->after('method');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('operation_logs') && Schema::hasColumn('operation_logs', 'request_url')) {
            Schema::table('operation_logs', function (Blueprint $table) {
                $table->dropColumn('request_url');
            });
        }
    }
}
