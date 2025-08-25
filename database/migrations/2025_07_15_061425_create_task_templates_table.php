<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
public function up(): void
    {
        Schema::create('task_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // E.g., "Payroll Processing"
            $table->text('description')->nullable();

            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->integer('acceptable_delay_days')->default(0); // Grace period in days
            $table->boolean('active')->default(true);

            // Simple frequency system
            $table->date('start_date')->nullable();
            $table->date('repeat_date')->nullable();

            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->foreign('assigned_to')->references('id')->on('users')->nullOnDelete();
            $table->boolean('is_renewal')->default(false);
            $table->integer('renewal_lead_days')->default(5);

            $table->boolean('approval_required')->default(false);
            $table->string('approver_email')->nullable();

            $table->boolean('is_template')->default(false);

            $table->unsignedTinyInteger('status')->default(0);
            $table->boolean('is_one_time')->default(false);

            $table->date('expiry_date')->nullable();
            $table->foreignId(column: 'factory_id')->constrained();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_templates');
    }
};

