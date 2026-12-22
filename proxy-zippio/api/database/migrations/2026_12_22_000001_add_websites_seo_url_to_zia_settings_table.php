<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->string('websites_seo_url', 512)->nullable()->after('install_checkout_url');
    });
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn('websites_seo_url');
    });
  }
};