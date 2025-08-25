<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpis', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('designation_id')->constrained()->onDelete('cascade');
            $table->text('description')->nullable();
            $table->decimal('weightage', 5, 2); // e.g., 20.00 for 20%
            $table->foreignId(column: 'factory_id')->constrained();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpis');
    }
};
