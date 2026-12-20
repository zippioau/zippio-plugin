<?php

use App\Models\ZiaSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->string('llm_api_url', 512)
        ->default(ZiaSetting::DEFAULT_ANTHROPIC_MESSAGES_API_URL)
        ->after('claude_api_key');
      $table->string('llm_api_format', 64)
        ->default(ZiaSetting::LLM_API_FORMAT_ANTHROPIC_MESSAGES)
        ->after('llm_api_url');
    });
  }

  public function down(): void
  {
    Schema::table('zia_settings', function (Blueprint $table) {
      $table->dropColumn(['llm_api_url', 'llm_api_format']);
    });
  }
};