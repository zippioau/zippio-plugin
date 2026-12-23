<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->char('price_currency', 3)->nullable()->after('marketing_cors_origins');
      $table->decimal('price_subscription_monthly', 10, 2)->nullable()->after('price_currency');
      $table->decimal('price_subscription_yearly', 10, 2)->nullable()->after('price_subscription_monthly');
      $table->decimal('price_install', 10, 2)->nullable()->after('price_subscription_yearly');
      $table->decimal('price_website_quote_from', 10, 2)->nullable()->after('price_install');
    });
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn([
        'price_currency',
        'price_subscription_monthly',
        'price_subscription_yearly',
        'price_install',
        'price_website_quote_from',
      ]);
    });
  }
};