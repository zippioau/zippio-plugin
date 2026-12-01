<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('google_api_settings', function (Blueprint $table) {
      $table->text('billing_credentials_path')->nullable()->after('places_enabled');
      $table->string('billing_account_name')->nullable()->after('billing_credentials_path');
      $table->decimal('min_balance_threshold', 12, 2)->nullable()->after('billing_account_name');
      $table->string('balance_notification_email')->nullable()->after('min_balance_threshold');
      $table->boolean('balance_notifications_enabled')->default(false)->after('balance_notification_email');
      $table->decimal('last_known_balance', 12, 2)->nullable()->after('balance_notifications_enabled');
      $table->timestamp('last_balance_checked_at')->nullable()->after('last_known_balance');
      $table->boolean('balance_alert_active')->default(false)->after('last_balance_checked_at');
    });
  }

  public function down(): void
  {
    Schema::table('google_api_settings', function (Blueprint $table) {
      $table->dropColumn([
        'billing_credentials_path',
        'billing_account_name',
        'min_balance_threshold',
        'balance_notification_email',
        'balance_notifications_enabled',
        'last_known_balance',
        'last_balance_checked_at',
        'balance_alert_active',
      ]);
    });
  }
};
