<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('proxy_alert_settings', function (Blueprint $table) {
      $table->json('recipients')->nullable()->after('id');
    });

    $rows = DB::table('proxy_alert_settings')->get();

    foreach ($rows as $row) {
      $recipients = array_values(array_filter([
        is_string($row->recipient_one ?? null) ? trim($row->recipient_one) : null,
        is_string($row->recipient_two ?? null) ? trim($row->recipient_two) : null,
      ], fn (?string $email) => is_string($email) && $email !== ''));

      DB::table('proxy_alert_settings')
        ->where('id', $row->id)
        ->update(['recipients' => json_encode($recipients)]);
    }

    Schema::table('proxy_alert_settings', function (Blueprint $table) {
      $table->dropColumn(['recipient_one', 'recipient_two']);
    });
  }

  public function down(): void
  {
    Schema::table('proxy_alert_settings', function (Blueprint $table) {
      $table->string('recipient_one')->nullable()->after('id');
      $table->string('recipient_two')->nullable()->after('recipient_one');
    });

    $rows = DB::table('proxy_alert_settings')->get();

    foreach ($rows as $row) {
      $decoded = json_decode($row->recipients ?? '[]', true);
      $recipients = is_array($decoded) ? $decoded : [];
      $one = isset($recipients[0]) && is_string($recipients[0]) ? trim($recipients[0]) : null;
      $two = isset($recipients[1]) && is_string($recipients[1]) ? trim($recipients[1]) : null;

      DB::table('proxy_alert_settings')
        ->where('id', $row->id)
        ->update([
          'recipient_one' => $one === '' ? null : $one,
          'recipient_two' => $two === '' ? null : $two,
        ]);
    }

    Schema::table('proxy_alert_settings', function (Blueprint $table) {
      $table->dropColumn('recipients');
    });
  }
};