<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('proxy_alert_settings', function (Blueprint $table) {
      $table->id();
      $table->string('recipient_one')->nullable();
      $table->string('recipient_two')->nullable();
      $table->unsignedSmallInteger('throttle_minutes')->default(60);
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('proxy_alert_settings');
  }
};