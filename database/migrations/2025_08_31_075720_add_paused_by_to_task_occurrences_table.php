
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('task_occurrences', function (Blueprint $table) {
            $table->unsignedBigInteger('paused_by')->nullable()->after('assigned_to');
            $table->foreign('paused_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('task_occurrences', function (Blueprint $table) {
            $table->dropForeign(['paused_by']);
            $table->dropColumn('paused_by');
        });
    }
};

