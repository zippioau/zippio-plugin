<?php

declare(strict_types=1);

defined('ABSPATH') || exit;

class Zippio_Seeder {
  private const DEMO_FORM_NAME = 'Demo Contact Form';
  private const DEMO_FORM_OPTION = 'zippio_demo_form_id';
  private const MAIN_PAGE_TITLE = 'Main page';

  /**
   * Seed demo plugin settings and a sample form.
   *
   * ## OPTIONS
   *
   * [--force]
   * : Run even when WORDPRESS_ENV is not "development".
   *
   * @when after_wp_load
   */
  public function __invoke(array $args, array $assoc_args): void {
    if (!$this->is_allowed_environment($assoc_args)) {
      WP_CLI::error(
        'Seeder refuses to run unless WORDPRESS_ENV is "development". Use --force to override.',
      );
    }

    $this->seed_settings();
    $form_id = $this->seed_demo_form();
    $this->seed_main_page_shortcode($form_id);

    WP_CLI::success(sprintf(
      'Seeded plugin settings and demo form (ID %d). Shortcode: %s',
      $form_id,
      zippio_form_shortcode_text($form_id),
    ));
  }

  /**
   * @param array<string, mixed> $assoc_args
   */
  private function is_allowed_environment(array $assoc_args): bool {
    if (!empty($assoc_args['force'])) {
      return true;
    }

    return defined('WORDPRESS_ENV') && WORDPRESS_ENV === 'development';
  }

  private function seed_settings(): void {
    $email_settings = Zippio_Settings_Sanitizer::sanitize_email_settings(
      $this->build_email_settings_raw(),
    );
    update_option('zippio_email_settings', $email_settings);

    update_option(
      'zippio_servicem8_settings',
      $this->build_servicem8_settings(),
    );
    update_option(
      'zippio_places_settings',
      $this->build_places_settings(),
    );
    update_option(
      'zippio_google_recaptcha_settings',
      $this->build_google_recaptcha_settings(),
    );

    WP_CLI::log('Updated global plugin settings.');
  }

  /**
   * @return array<string, mixed>
   */
  private function build_email_settings_raw(): array {
    $mailer_password = $this->read_env('MAILER_PASSWORD');
    $use_smtp = $this->read_env('MAILER_HOST') !== '' && $mailer_password !== '';

    return [
      'from' => $this->read_env('MAILER_FROM', get_option('admin_email', 'noreply@example.com')),
      'fromName' => $this->read_env('MAILER_FROM_NAME', 'Zippio Demo'),
      'to' => $this->read_env('MAILER_TO', get_option('admin_email', 'admin@example.com')),
      'use_smtp' => $use_smtp,
      'smtp_host' => $this->read_env('MAILER_HOST', 'smtp.example.com'),
      'smtp_encryption' => $this->read_env('MAILER_ENCRYPTION', 'ssl'),
      'smtp_port' => (int) $this->read_env('MAILER_PORT', '465'),
      'smtp_username' => $this->read_env('MAILER_USERNAME', 'demo-smtp-user'),
      'smtp_password' => $mailer_password,
    ];
  }

  /**
   * ServiceM8 credentials are managed via OAuth (see Settings → ServiceM8).
   *
   * @return array<string, mixed>
   */
  private function build_servicem8_settings(): array {
    return [];
  }

  /**
   * @return array<string, mixed>
   */
  private function build_places_settings(): array {
    return [
      'enabled' => false,
      'country' => $this->read_env('PLACES_COUNTRY', 'AU'),
    ];
  }

  /**
   * @return array<string, mixed>
   */
  private function build_google_recaptcha_settings(): array {
    $secret_key = $this->read_env('GOOGLE_RECAPTCHA_SECRET_KEY');
    $public_key = $this->read_env('GOOGLE_RECAPTCHA_PUBLIC_KEY');

    return [
      'enabled' => $secret_key !== '' && $public_key !== '',
      'public_key' => $public_key,
      'secret_key' => $secret_key !== '' ? Zippio_Secrets::encrypt($secret_key) : '',
    ];
  }

  private function seed_demo_form(): int {
    $record = $this->build_demo_form_record();
    $repository = zippio_form_repository();
    $existing_id = $this->find_demo_form_id();

    if ($existing_id !== null) {
      $repository->update($existing_id, $record);
      update_option(self::DEMO_FORM_OPTION, $existing_id);
      WP_CLI::log(sprintf('Updated existing demo form (ID %d).', $existing_id));

      return $existing_id;
    }

    $form_id = $repository->insert($record);
    if ($form_id === false) {
      WP_CLI::error('Failed to insert demo form.');
    }

    update_option(self::DEMO_FORM_OPTION, $form_id);
    WP_CLI::log(sprintf('Created demo form (ID %d).', $form_id));

    return $form_id;
  }

  private function seed_main_page_shortcode(int $form_id): void {
    $page = $this->find_page_by_title(self::MAIN_PAGE_TITLE);
    if ($page === null) {
      WP_CLI::log(sprintf(
        'Main page "%s" not found; skipped inserting form shortcode.',
        self::MAIN_PAGE_TITLE,
      ));

      return;
    }

    $shortcode = zippio_form_shortcode_text($form_id);
    $content = (string) $page->post_content;

    if (str_contains($content, $shortcode)) {
      WP_CLI::log('Form shortcode already present on Main page.');

      return;
    }

    $updated_content = $content === ''
      ? $shortcode
      : rtrim($content)."\n\n".$shortcode;

    $result = wp_update_post([
      'ID' => (int) $page->ID,
      'post_content' => $updated_content,
    ], true);

    if (is_wp_error($result)) {
      WP_CLI::error(sprintf(
        'Failed to update Main page with form shortcode: %s',
        $result->get_error_message(),
      ));
    }

    WP_CLI::log('Inserted form shortcode into Main page.');
  }

  private function find_page_by_title(string $title, string $post_type = 'page'): ?WP_Post {
    $query = new WP_Query([
      'post_type' => $post_type,
      'title' => $title,
      'post_status' => 'all',
      'posts_per_page' => 1,
      'no_found_rows' => true,
      'ignore_sticky_posts' => true,
      'update_post_term_cache' => false,
      'update_post_meta_cache' => false,
    ]);

    if (empty($query->posts)) {
      return null;
    }

    $post = $query->posts[0];

    return $post instanceof WP_Post ? $post : null;
  }

  private function find_demo_form_id(): ?int {
    $stored_id = get_option(self::DEMO_FORM_OPTION);
    if (is_numeric($stored_id)) {
      $stored_id = (int) $stored_id;
      if (zippio_form_repository()->find_by_id($stored_id) !== null) {
        return $stored_id;
      }
    }

    foreach (zippio_form_repository()->find_all() as $form) {
      if (($form['name'] ?? '') === self::DEMO_FORM_NAME) {
        $id = (int) $form['id'];
        update_option(self::DEMO_FORM_OPTION, $id);

        return $id;
      }
    }

    return null;
  }

  /**
   * @return array{name: string, fields: string, email: string, customer_email: string, servicem8: string}
   */
  private function build_demo_form_record(): array {
    $fields = [
      [
        'type' => 'text',
        'label' => 'First Name',
        'variable' => 'first_name',
        'placeholder' => 'Jane',
        'is_required' => true,
      ],
      [
        'type' => 'text',
        'label' => 'Last Name',
        'variable' => 'last_name',
        'placeholder' => 'Doe',
        'is_required' => true,
      ],
      [
        'type' => 'email',
        'label' => 'Email',
        'variable' => 'email',
        'placeholder' => 'jane@example.com',
        'is_required' => true,
      ],
      [
        'type' => 'text',
        'label' => 'Phone',
        'variable' => 'phone',
        'placeholder' => '+1 400 000 000',
        'is_required' => false,
      ],
      [
        'type' => 'select',
        'label' => 'Service Type',
        'variable' => 'service_type',
        'placeholder' => 'Choose a service',
        'is_required' => true,
        'is_show_note' => true,
        'options' => [
          ['value' => 'repair', 'note' => 'On-site diagnostics and fixes'],
          ['value' => 'installation', 'note' => 'New equipment setup'],
          ['value' => 'maintenance', 'note' => 'Scheduled preventive service'],
        ],
      ],
      [
        'type' => 'address',
        'label' => 'Job Address',
        'variable' => 'job_address',
        'placeholder' => 'Start typing an address',
        'is_required' => true,
      ],
      [
        'type' => 'date',
        'label' => 'Preferred Date',
        'variable' => 'preferred_date',
        'placeholder' => 'DD/MM/YYYY',
        'is_required' => false,
        'enabled_days' => [1, 2, 3, 4, 5],
      ],
      [
        'type' => 'time',
        'label' => 'Preferred Time',
        'variable' => 'preferred_time',
        'placeholder' => 'Select a time',
        'is_required' => false,
        'is_show_note' => false,
        'options' => [
          ['value' => '09:00', 'note' => 'Morning', 'enabled_days' => [1, 2, 3, 4, 5]],
          ['value' => '13:00', 'note' => 'Afternoon', 'enabled_days' => [1, 2, 3, 4, 5]],
        ],
      ],
      [
        'type' => 'textarea',
        'label' => 'Message',
        'variable' => 'message',
        'placeholder' => 'Tell us about your request',
        'is_required' => false,
      ],
      [
        'type' => 'file',
        'label' => 'Attachment',
        'variable' => 'attachment',
        'is_required' => false,
        'max_files' => 2,
      ],
      [
        'type' => 'editor',
        'content' => '<p><strong>Need help?</strong> Call us on <a href="tel:+1400000000">+1 400 000 000</a>.</p>',
      ],
    ];

    $email = [
      'enabled' => true,
      'subject' => 'New demo submission from [first_name] [last_name]',
      'message' => "A new demo form was submitted.\n\n"
        ."Name: [first_name] [last_name]\n"
        ."Email: [email]\n"
        ."Phone: [phone]\n"
        ."Service: [service_type]\n"
        ."Address: [job_address]\n"
        ."Preferred: [preferred_date] at [preferred_time]\n\n"
        ."Message:\n[message]",
    ];

    $customer_email = [
      'enabled' => true,
      'subject' => 'Thanks for contacting us, [first_name]!',
      'message' => "Hi [first_name],\n\n"
        ."We received your request for [service_type] and will be in touch shortly.\n\n"
        ."Regards,\nZippio Demo",
    ];

    $servicem8 = [
      'enabled' => true,
      'staff_uuid' => '',
      'job_category_uuid' => '',
      'job_address' => '[job_address]',
      'job_description' => "Service: [service_type]\n\nCustomer message:\n[message]",
      'work_completed' => '',
      'job_date' => '[preferred_date]',
      'job_time' => '[preferred_time]',
      'job_contact_first' => '[first_name]',
      'job_contact_last' => '[last_name]',
      'job_contact_email' => '[email]',
      'job_contact_phone' => '[phone]',
      'job_contact_mobile' => '[phone]',
    ];

    return [
      'name' => self::DEMO_FORM_NAME,
      'fields' => wp_json_encode($fields) ?: '[]',
      'email' => wp_json_encode(zippio_sanitize_email_integration($email)) ?: '{}',
      'customer_email' => wp_json_encode(zippio_sanitize_email_integration($customer_email)) ?: '{}',
      'servicem8' => wp_json_encode(zippio_sanitize_servicem8_integration($servicem8)) ?: '{}',
    ];
  }

  private function read_env(string $name, string $default = ''): string {
    $value = getenv($name);
    if ($value === false || $value === '') {
      return $default;
    }

    return trim($value);
  }
}
