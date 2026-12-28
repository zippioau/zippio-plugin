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
      $table->string('contact_url', 512)->nullable()->after('websites_seo_url');
    });

    $rows = DB::table('zia_settings')
      ->select(['id', 'install_checkout_url', 'contact_url'])
      ->whereNotNull('install_checkout_url')
      ->get();

    foreach ($rows as $row) {
      if ($row->contact_url !== null) {
        continue;
      }

      DB::table('zia_settings')->where('id', $row->id)->update([
        'contact_url' => $row->install_checkout_url,
      ]);
    }
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn('contact_url');
    });
  }
};