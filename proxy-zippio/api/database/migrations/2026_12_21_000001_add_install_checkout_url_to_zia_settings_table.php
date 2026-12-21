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
      $table->string('install_checkout_url', 512)->nullable()->after('install_email');
    });

    DB::table('zia_settings')
      ->where('support_email', 'info@zippio.com.au')
      ->update(['support_email' => 'support@zippio.com.au']);
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn('install_checkout_url');
    });
  }
};