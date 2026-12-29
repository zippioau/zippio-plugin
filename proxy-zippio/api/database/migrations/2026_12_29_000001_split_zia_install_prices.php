<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->decimal('price_wordpress_tune_up', 10, 2)->nullable()->after('price_subscription_yearly');
      $table->decimal('price_professional_install', 10, 2)->nullable()->after('price_wordpress_tune_up');
    });

    DB::table('zia_settings')->update([
      'price_wordpress_tune_up' => DB::raw('price_install'),
      'price_professional_install' => DB::raw('price_install'),
    ]);

    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn('price_install');
    });
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->decimal('price_install', 10, 2)->nullable()->after('price_subscription_yearly');
    });

    DB::table('zia_settings')->update([
      'price_install' => DB::raw('COALESCE(price_professional_install, price_wordpress_tune_up)'),
    ]);

    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn([
        'price_wordpress_tune_up',
        'price_professional_install',
      ]);
    });
  }
};