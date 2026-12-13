<?php

namespace Tests\Feature\Settings;

use App\Filament\Pages\ManageSettings;
use App\Mail\EnquiryReceived;
use App\Mail\TestMail;
use App\Models\Enquiry;
use App\Models\SiteSetting;
use App\Support\Enquiries\EnquiryNotifier;
use App\Support\Roles;
use App\Support\Settings\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\SeedsAccessControl;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase, SeedsAccessControl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccessControl();
    }

    public function test_admin_values_override_env_config(): void
    {
        SiteSetting::factory()->create([
            'mail_host' => 'smtp.example.test',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'borak@example.test',
            'mail_password' => 'secret-smtp-password',
            'mail_from_address' => 'noreply@example.test',
            'mail_from_name' => 'Borak Test',
        ]);

        $resolved = app(MailSettings::class)->resolved();

        $this->assertSame('smtp.example.test', $resolved['host']);
        $this->assertSame(587, $resolved['port']);
        $this->assertSame('tls', $resolved['encryption']);
        $this->assertSame('borak@example.test', $resolved['username']);
        $this->assertSame('secret-smtp-password', $resolved['password']);
        $this->assertSame('noreply@example.test', $resolved['from_address']);
        $this->assertSame('Borak Test', $resolved['from_name']);

        app(MailSettings::class)->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.test', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('tls', config('mail.mailers.smtp.scheme'));
        $this->assertSame('borak@example.test', config('mail.mailers.smtp.username'));
        $this->assertSame('secret-smtp-password', config('mail.mailers.smtp.password'));
        $this->assertNull(config('mail.mailers.smtp.url'));
        $this->assertSame('noreply@example.test', config('mail.from.address'));
        $this->assertSame('Borak Test', config('mail.from.name'));
    }

    public function test_empty_admin_values_fall_back_to_env_config(): void
    {
        SiteSetting::factory()->create();

        $before = [
            'default' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        $resolved = app(MailSettings::class)->resolved();

        $this->assertSame($before['host'], $resolved['host']);
        $this->assertSame((int) $before['port'], $resolved['port']);
        $this->assertSame($before['from_address'], $resolved['from_address']);
        $this->assertSame($before['from_name'], $resolved['from_name']);

        app(MailSettings::class)->apply();

        $this->assertSame($before['default'], config('mail.default'));
        $this->assertSame($before['host'], config('mail.mailers.smtp.host'));
        $this->assertSame((int) $before['port'], (int) config('mail.mailers.smtp.port'));
        $this->assertSame($before['from_address'], config('mail.from.address'));
        $this->assertSame($before['from_name'], config('mail.from.name'));
    }

    public function test_password_is_stored_encrypted_and_never_rendered(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['mail_password' => 'secret-smtp-password'])
            ->call('save')
            ->assertHasNoFormErrors();

        $raw = DB::table('site_settings')->value('mail_password');

        $this->assertNotEmpty($raw);
        $this->assertNotSame('secret-smtp-password', $raw);
        $this->assertSame('secret-smtp-password', SiteSetting::query()->firstOrFail()->mail_password);

        Livewire::test(ManageSettings::class)
            ->assertOk()
            ->assertSee('SMTP host')
            ->assertDontSee('secret-smtp-password');
    }

    public function test_saving_settings_keeps_saved_password_when_blank(): void
    {
        SiteSetting::factory()->create([
            'mail_host' => 'smtp.example.test',
            'mail_password' => 'original-secret',
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['mail_host' => 'smtp2.example.test'])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = SiteSetting::query()->firstOrFail();

        $this->assertSame('smtp2.example.test', $settings->mail_host);
        $this->assertSame('original-secret', $settings->mail_password);
    }

    public function test_updating_password_replaces_saved_password(): void
    {
        SiteSetting::factory()->create(['mail_password' => 'original-secret']);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->fillForm(['mail_password' => 'new-secret'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('new-secret', SiteSetting::query()->firstOrFail()->mail_password);
    }

    public function test_enquiry_received_reply_to_is_a_valid_address(): void
    {
        $enquiry = Enquiry::factory()->create([
            'email' => 'visitor@example.test',
            'name' => 'Visitor Name',
        ]);

        $envelope = (new EnquiryReceived($enquiry))->envelope();

        $this->assertCount(1, $envelope->replyTo);
        $this->assertSame('visitor@example.test', $envelope->replyTo[0]->address);
        $this->assertSame('Visitor Name', $envelope->replyTo[0]->name);
    }

    public function test_enquiry_send_uses_admin_config_and_records_failure(): void
    {
        SiteSetting::factory()->create([
            'mail_host' => 'smtp.example.test',
            'mail_port' => 587,
            'mail_from_address' => 'noreply@example.test',
            'enquiry_email' => 'sales@example.test',
        ]);

        $enquiry = Enquiry::factory()->create();

        $this->assertFalse(app(EnquiryNotifier::class)->notify($enquiry));

        // The notifier applies the admin config right before sending:
        // the runtime config must show the admin host after the send.
        $this->assertSame('smtp.example.test', config('mail.mailers.smtp.host'));

        $error = $enquiry->fresh()->email_error;

        $this->assertNotNull($error);
        $this->assertStringNotContainsString('No enquiry email is configured', $error);
    }

    public function test_test_mail_action_succeeds_with_env_mailer(): void
    {
        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Mail::fake();

        Livewire::test(ManageSettings::class)
            ->callAction('sendTestMail', ['test_email' => 'admin@example.test'])
            ->assertHasNoActionErrors()
            ->assertNotified('Test email sent');

        Mail::assertSent(TestMail::class, 'admin@example.test');
    }

    public function test_test_mail_action_fails_cleanly_with_unreachable_host(): void
    {
        SiteSetting::factory()->create([
            'mail_host' => 'smtp.example.test',
            'mail_port' => 587,
        ]);

        $admin = $this->userWithRole(Roles::ADMINISTRATOR);

        $this->actingAs($admin);

        Livewire::test(ManageSettings::class)
            ->callAction('sendTestMail', ['test_email' => 'admin@example.test'])
            ->assertHasNoActionErrors()
            ->assertNotified('Test email failed');
    }

    public function test_test_mail_action_is_only_offered_to_settings_editors(): void
    {
        $this->actingAs($this->userWithRole(Roles::ADMINISTRATOR));

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Send test mail')
            ->assertSee('sendTestMail');

        $this->actingAs($this->userWithRole(Roles::VIEWER));

        // The viewer can read the settings page, but the action itself
        // (and its Livewire name) must not render for them.
        $this->get('/admin/settings')
            ->assertOk()
            ->assertDontSee('sendTestMail');
    }
}
