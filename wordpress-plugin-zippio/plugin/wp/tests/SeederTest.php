<?php

declare(strict_types=1);

namespace Zippio\Tests;

use Zippio_Seeder;

/**
 * Development seeder WP-CLI command.
 *
 * @covers \Zippio_Seeder
 */
final class SeederTest extends TestCase {
  private const DEMO_FORM_NAME = 'Demo Contact Form';

  /** @var list<string> */
  private const SEEDER_ENV_VARS = [
    'MAILER_PASSWORD',
    'MAILER_HOST',
    'MAILER_FROM',
    'MAILER_FROM_NAME',
    'MAILER_TO',
    'MAILER_ENCRYPTION',
    'MAILER_PORT',
    'MAILER_USERNAME',
    'PLACES_COUNTRY',
    'GOOGLE_RECAPTCHA_SECRET_KEY',
    'GOOGLE_RECAPTCHA_PUBLIC_KEY',
  ];

  private Zippio_Seeder $seeder;

  protected function setUp(): void {
    parent::setUp();

    if (!defined('WORDPRESS_ENV')) {
      define('WORDPRESS_ENV', 'development');
    }

    zippio_test_reset_options();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_cli();
    zippio_test_reset_pages();
    $this->clear_seeder_env();

    $this->seeder = new Zippio_Seeder();
  }

  protected function tearDown(): void {
    $this->clear_seeder_env();
    zippio_test_reset_options();
    zippio_test_reset_wpdb();
    zippio_test_reset_wp_cli();
    zippio_test_reset_pages();
    parent::tearDown();
  }

  public function test_invoke_seeds_email_settings_with_defaults(): void {
    zippio_test_set_option('admin_email', 'admin@test.local');

    ($this->seeder)([], []);

    $email = get_option('zippio_email_settings');
    $this->assertIsArray($email);
    $this->assertSame('admin@test.local', $email['from']);
    $this->assertSame('Zippio Demo', $email['fromName']);
    $this->assertSame('admin@test.local', $email['to']);
    $this->assertFalse($email['use_smtp']);
    $this->assertSame('smtp.example.com', $email['smtp_host']);
    $this->assertSame('ssl', $email['smtp_encryption']);
    $this->assertSame(465, $email['smtp_port']);
    $this->assertSame('demo-smtp-user', $email['smtp_username']);
    $this->assertSame('', $email['smtp_password']);
  }

  public function test_invoke_seeds_email_settings_from_env_and_encrypts_smtp_password(): void {
    $this->set_seeder_env([
      'MAILER_FROM' => 'sender@test.local',
      'MAILER_FROM_NAME' => 'Sender Name',
      'MAILER_TO' => 'recipient@test.local',
      'MAILER_HOST' => 'smtp.test.local',
      'MAILER_ENCRYPTION' => 'tls',
      'MAILER_PORT' => '587',
      'MAILER_USERNAME' => 'smtp-user',
      'MAILER_PASSWORD' => 'smtp-secret',
    ]);

    ($this->seeder)([], []);

    $email = get_option('zippio_email_settings');
    $this->assertIsArray($email);
    $this->assertSame('sender@test.local', $email['from']);
    $this->assertSame('Sender Name', $email['fromName']);
    $this->assertSame('recipient@test.local', $email['to']);
    $this->assertTrue($email['use_smtp']);
    $this->assertSame('smtp.test.local', $email['smtp_host']);
    $this->assertSame('tls', $email['smtp_encryption']);
    $this->assertSame(587, $email['smtp_port']);
    $this->assertSame('smtp-user', $email['smtp_username']);
    $this->assertTrue(\Zippio_Secrets::is_encrypted($email['smtp_password']));
    $this->assertSame('smtp-secret', \Zippio_Secrets::decrypt($email['smtp_password']));
  }

  public function test_invoke_seeds_empty_servicem8_settings(): void {
    ($this->seeder)([], []);

    $servicem8 = get_option('zippio_servicem8_settings');
    $this->assertIsArray($servicem8);
    $this->assertSame([], $servicem8);
  }

  public function test_invoke_seeds_places_settings_from_env(): void {
    $this->set_seeder_env([
      'PLACES_COUNTRY' => 'NZ',
    ]);

    ($this->seeder)([], []);

    $places = get_option('zippio_places_settings');
    $this->assertIsArray($places);
    $this->assertFalse($places['enabled']);
    $this->assertSame('NZ', $places['country']);
    $this->assertArrayNotHasKey('api_key', $places);
  }

  public function test_invoke_seeds_google_recaptcha_settings_from_env(): void {
    $this->set_seeder_env([
      'GOOGLE_RECAPTCHA_SECRET_KEY' => 'recaptcha-secret',
      'GOOGLE_RECAPTCHA_PUBLIC_KEY' => 'recaptcha-public',
    ]);

    ($this->seeder)([], []);

    $recaptcha = get_option('zippio_google_recaptcha_settings');
    $this->assertIsArray($recaptcha);
    $this->assertTrue($recaptcha['enabled']);
    $this->assertSame('recaptcha-public', $recaptcha['public_key']);
    $this->assertTrue(\Zippio_Secrets::is_encrypted($recaptcha['secret_key']));
    $this->assertSame('recaptcha-secret', \Zippio_Secrets::decrypt($recaptcha['secret_key']));
  }

  public function test_invoke_seeds_disabled_integrations_when_env_keys_are_missing(): void {
    ($this->seeder)([], []);

    $servicem8 = get_option('zippio_servicem8_settings');
    $places = get_option('zippio_places_settings');
    $recaptcha = get_option('zippio_google_recaptcha_settings');

    $this->assertIsArray($servicem8);
    $this->assertSame([], $servicem8);

    $this->assertIsArray($places);
    $this->assertFalse($places['enabled']);
    $this->assertSame('AU', $places['country']);
    $this->assertArrayNotHasKey('api_key', $places);

    $this->assertIsArray($recaptcha);
    $this->assertFalse($recaptcha['enabled']);
    $this->assertSame('', $recaptcha['public_key']);
    $this->assertSame('', $recaptcha['secret_key']);
  }

  public function test_invoke_populates_all_settings_options(): void {
    ($this->seeder)([], []);

    $this->assertIsArray(get_option('zippio_email_settings'));
    $this->assertIsArray(get_option('zippio_servicem8_settings'));
    $this->assertIsArray(get_option('zippio_places_settings'));
    $this->assertIsArray(get_option('zippio_google_recaptcha_settings'));
    $this->assertContains('Updated global plugin settings.', \WP_CLI::$logs);
  }

  public function test_invoke_creates_demo_form_with_expected_fields(): void {
    ($this->seeder)([], []);

    $form = $this->find_demo_form();
    $fields = json_decode($form['fields'], true);
    $this->assertIsArray($fields);
    $this->assertCount(11, $fields);

    $variables = array_values(array_filter(array_map(
      static fn (array $field): string => (string) ($field['variable'] ?? ''),
      $fields,
    )));
    $this->assertSame(
      [
        'first_name',
        'last_name',
        'email',
        'phone',
        'service_type',
        'job_address',
        'preferred_date',
        'preferred_time',
        'message',
        'attachment',
      ],
      $variables,
    );

    $fields_by_variable = [];
    foreach ($fields as $field) {
      if (isset($field['variable'])) {
        $fields_by_variable[$field['variable']] = $field;
      }
    }

    $this->assertSame('select', $fields_by_variable['service_type']['type']);
    $this->assertTrue($fields_by_variable['service_type']['is_show_note']);
    $this->assertSame(
      ['repair', 'installation', 'maintenance'],
      array_column($fields_by_variable['service_type']['options'], 'value'),
    );
    $this->assertSame(
      [
        'On-site diagnostics and fixes',
        'New equipment setup',
        'Scheduled preventive service',
      ],
      array_column($fields_by_variable['service_type']['options'], 'note'),
    );
    $this->assertSame('address', $fields_by_variable['job_address']['type']);
    $this->assertSame([1, 2, 3, 4, 5], $fields_by_variable['preferred_date']['enabled_days']);
    $this->assertSame(
      ['09:00', '13:00'],
      array_column($fields_by_variable['preferred_time']['options'], 'value'),
    );
    $this->assertArrayNotHasKey('no_same_day', $fields_by_variable['preferred_date']);
    $this->assertArrayNotHasKey('minimum_notice_hours', $fields_by_variable['preferred_time']);
    $this->assertArrayNotHasKey('date_variable', $fields_by_variable['preferred_time']);
    $this->assertSame(2, $fields_by_variable['attachment']['max_files']);

    $editor_field = $fields[10];
    $this->assertSame('editor', $editor_field['type']);
    $this->assertStringContainsString('Need help?', $editor_field['content']);
  }

  public function test_invoke_creates_demo_form_with_enabled_integrations(): void {
    ($this->seeder)([], []);

    $form = $this->find_demo_form();

    $email = json_decode($form['email'], true);
    $customer_email = json_decode($form['customer_email'], true);
    $servicem8 = json_decode($form['servicem8'], true);

    $this->assertIsArray($email);
    $this->assertTrue($email['enabled']);
    $this->assertSame('New demo submission from [first_name] [last_name]', $email['subject']);
    $this->assertStringContainsString('[service_type]', $email['message']);

    $this->assertIsArray($customer_email);
    $this->assertTrue($customer_email['enabled']);
    $this->assertSame('Thanks for contacting us, [first_name]!', $customer_email['subject']);
    $this->assertStringContainsString('[service_type]', $customer_email['message']);

    $this->assertIsArray($servicem8);
    $this->assertTrue($servicem8['enabled']);
    $this->assertSame('[job_address]', $servicem8['job_address']);
    $this->assertSame('[first_name]', $servicem8['job_contact_first']);
    $this->assertSame('[last_name]', $servicem8['job_contact_last']);
    $this->assertSame('[email]', $servicem8['job_contact_email']);
    $this->assertSame('[phone]', $servicem8['job_contact_phone']);
    $this->assertSame('[preferred_date]', $servicem8['job_date']);
    $this->assertSame('[preferred_time]', $servicem8['job_time']);
  }

  public function test_invoke_inserts_form_shortcode_into_main_page(): void {
    zippio_test_create_page('Main page', 'Welcome to the demo site.');

    ($this->seeder)([], []);

    $form = $this->find_demo_form();
    $shortcode = zippio_form_shortcode_text((int) $form['id']);
    $page = get_page_by_title('Main page', OBJECT, 'page');

    $this->assertNotNull($page);
    $this->assertStringContainsString('Welcome to the demo site.', $page->post_content);
    $this->assertStringContainsString($shortcode, $page->post_content);
    $this->assertContains('Inserted form shortcode into Main page.', \WP_CLI::$logs);
  }

  public function test_invoke_does_not_duplicate_main_page_shortcode_on_rerun(): void {
    zippio_test_create_page('Main page');

    ($this->seeder)([], []);
    ($this->seeder)([], []);

    $form = $this->find_demo_form();
    $shortcode = zippio_form_shortcode_text((int) $form['id']);
    $page = get_page_by_title('Main page', OBJECT, 'page');

    $this->assertNotNull($page);
    $this->assertSame($shortcode, $page->post_content);
    $this->assertContains('Form shortcode already present on Main page.', \WP_CLI::$logs);
  }

  public function test_invoke_is_idempotent_and_updates_existing_demo_form(): void {
    ($this->seeder)([], []);
    $first_form = $this->find_demo_form();
    $first_id = (int) $first_form['id'];

    zippio_form_repository()->update($first_id, [
      'name' => 'Stale Demo Name',
      'fields' => '[]',
    ]);

    ($this->seeder)([], []);

    $forms = zippio_form_repository()->find_all();
    $this->assertCount(1, $forms);
    $this->assertSame($first_id, (int) $forms[0]['id']);
    $this->assertSame(self::DEMO_FORM_NAME, $forms[0]['name']);

    $fields = json_decode($forms[0]['fields'], true);
    $this->assertIsArray($fields);
    $this->assertCount(11, $fields);
    $this->assertContains('Updated existing demo form (ID '.$first_id.').', \WP_CLI::$logs);
    $this->assertStringContainsString(
      zippio_form_shortcode_text($first_id),
      (string) \WP_CLI::$last_success,
    );
  }

  /**
   * @param array<string, string> $values
   */
  private function set_seeder_env(array $values): void {
    foreach ($values as $name => $value) {
      putenv($name.'='.$value);
    }
  }

  private function clear_seeder_env(): void {
    foreach (self::SEEDER_ENV_VARS as $name) {
      putenv($name);
    }
  }

  /**
   * @return array<string, mixed>
   */
  private function find_demo_form(): array {
    foreach (zippio_form_repository()->find_all() as $form) {
      if (($form['name'] ?? '') === self::DEMO_FORM_NAME) {
        return $form;
      }
    }

    $this->fail('Demo form was not seeded.');
  }
}
