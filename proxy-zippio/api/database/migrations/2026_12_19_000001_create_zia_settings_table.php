<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('zia_settings', function (Blueprint $table) {
      $table->id();
      $table->text('claude_api_key')->nullable();
      $table->string('claude_model_id');
      $table->unsignedSmallInteger('website_daily_cap');
      $table->unsignedSmallInteger('plugin_setup_daily_cap');
      $table->unsignedSmallInteger('plugin_post_setup_daily_cap');
      $table->string('support_email');
      $table->string('install_email');
      $table->string('waitlist_email');
      $table->json('website_quote_recipients');
      $table->json('marketing_cors_origins');
      $table->timestamps();
    });
  }

  public function down(): void
  {
    Schema::dropExists('zia_settings');
  }
};