<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\TaskStatusEnum;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('task_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();

            $table->date('due_date');
            $table->dateTime('completed_at')->nullable();
            $table->tinyInteger('status')->default(TaskStatusEnum::Pending->value);
            $table->text('remarks')->nullable();
            $table->date('expiry_date')->nullable();

            $table->timestamps();

            // Prevent duplicate tasks for the same template and date
            $table->unique(['task_template_id', 'due_date']);
            $table->foreignId(column: 'factory_id')->constrained();
            $table->softDeletes();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_occurrences');
    }
};
