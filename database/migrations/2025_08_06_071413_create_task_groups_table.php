<?php
// database/migrations/xxxx_xx_xx_create_task_groups_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
public function up() {
Schema::create('task_groups', function (Blueprint $table) {
$table->id();
$table->string('name');
$table->timestamps();
});

Schema::create('task_group_task_template', function (Blueprint $table) {
$table->id();
$table->foreignId('task_group_id')->constrained();
$table->foreignId('task_template_id')->constrained();
});
}
public function down() {
Schema::dropIfExists('task_group_task_template');
Schema::dropIfExists('task_groups');
}
};
