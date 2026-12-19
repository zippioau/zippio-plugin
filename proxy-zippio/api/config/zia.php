<?php

return [
  'anthropic_api_url' => env('ZIA_ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
  'anthropic_version' => env('ZIA_ANTHROPIC_VERSION', '2023-06-01'),
  'max_message_length' => 4000,
  'max_history_turns' => 20,
  'claude_max_output_tokens' => 1024,
  'servicem8_api_base' => env('ZIA_SERVICEM8_API_BASE', 'https://api.servicem8.com/api_1.0/'),
  'waitlist_badge_name' => 'Zia waitlist',
  'website_quote_badge_name' => 'Website quote',
  'seed_plugin_version' => env('ZIA_SEED_PLUGIN_VERSION', '1.0.8'),
  'website_visitor_token_secret' => env('ZIA_WEBSITE_VISITOR_TOKEN_SECRET'),
  'website_ip_daily_cap' => (int) env('ZIA_WEBSITE_IP_DAILY_CAP', 60),
];