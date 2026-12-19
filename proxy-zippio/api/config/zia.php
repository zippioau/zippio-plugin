<?php

return [
  'anthropic_api_url' => env('ZIA_ANTHROPIC_API_URL', 'https://api.anthropic.com/v1/messages'),
  'anthropic_version' => env('ZIA_ANTHROPIC_VERSION', '2023-06-01'),
  'max_message_length' => 4000,
  'max_history_turns' => 20,
  'claude_max_output_tokens' => 1024,
];