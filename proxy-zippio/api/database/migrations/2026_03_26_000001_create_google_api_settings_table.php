<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('google_api_settings', function (Blueprint $table) {
      $table->id();
      $table->text('google_api_key')->nullable();
      $table->boolean('places_enabled')->default(true);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('google_api_settings');
  }
};
