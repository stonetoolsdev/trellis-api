<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void
  {
    Schema::create('task_list_template_items', function (Blueprint $table) {
      $table->uuid('id')->primary();
      $table->foreignUuid('template_id')->constrained('task_list_templates')->cascadeOnDelete();
      $table->string('title');
      $table->text('description')->nullable();
      $table->string('priority')->nullable();
      $table->unsignedInteger('order')->default(0);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('task_list_template_items');
  }
};