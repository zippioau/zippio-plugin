<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->char('price_currency', 3)->nullable()->default(null)->change();
      $table->decimal('price_install', 10, 2)->nullable()->default(null)->change();
      $table->decimal('price_website_quote_from', 10, 2)->nullable()->default(null)->change();
    });
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->char('price_currency', 3)->default('aud')->nullable(false)->change();
      $table->decimal('price_install', 10, 2)->default(275)->nullable(false)->change();
      $table->decimal('price_website_quote_from', 10, 2)->default(1500)->nullable(false)->change();
    });
  }
};