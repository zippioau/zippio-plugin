<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('zia_chat_logs', function (Blueprint $table) {
      $table->id();
      $table->string('channel', 32);
      $table->unsignedBigInteger('install_id')->nullable();
      $table->string('visitor_id', 64)->nullable();
      $table->string('cap_bucket', 32)->nullable();
      $table->string('plugin_version', 32)->nullable();
      $table->unsignedBigInteger('knowledge_pack_id')->nullable();
      $table->string('model_id', 128)->nullable();
      $table->json('transcript');
      $table->timestamps();

      $table->index(['install_id', 'cap_bucket', 'created_at']);
      $table->index(['visitor_id', 'cap_bucket', 'created_at']);
    });
  }

  public function down(): void
  {
    Schema::dropExists('zia_chat_logs');
  }
};