<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('zia_knowledge_packs', function (Blueprint $table) {
      $table->id();
      $table->string('plugin_version', 32)->nullable()->unique();
      $table->longText('body');
      $table->boolean('is_fallback')->default(false);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('zia_knowledge_packs');
  }
};