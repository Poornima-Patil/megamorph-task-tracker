<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('task_occurrences', function (Blueprint $table) {
            $table->foreignId('priority_id')
                ->nullable()
                ->after('status')
                ->constrained('priorities')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('task_occurrences', function (Blueprint $table) {
            $table->dropForeign(['priority_id']);
            $table->dropColumn('priority_id');
        });
    }
};
