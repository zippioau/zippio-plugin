<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('servicem8_settings', function (Blueprint $table) {
      $table->id();
      $table->string('app_id')->nullable();
      $table->text('client_secret')->nullable();
      $table->boolean('oauth_enabled')->default(false);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('servicem8_settings');
  }
};
