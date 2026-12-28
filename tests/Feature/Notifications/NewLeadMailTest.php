<?php

declare(strict_types=1);

use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Notifications\Mail\NewLeadMail;
use Carbon\CarbonImmutable;

/**
 * A service request from Sara, as the LeadReader would summarise it.
 *
 * @param  array<string, mixed>  $overrides
 */
function newLeadMailSummary(array $overrides = []): LeadSummary
{
    return new LeadSummary(...[
        'id' => '01JLEAD0000000000000000000',
        'formType' => 'service_request',
        'status' => 'new',
        'contactName' => 'سارة أحمد',
        'email' => 'sara@example.com',
        'phone' => '010 1234 5678',
        'phoneE164' => '+201012345678',
        'message' => 'أحتاج شعارًا جديدًا.',
        'answers' => [
            ['key' => 'name', 'label' => 'الاسم', 'value' => 'سارة أحمد', 'type' => 'text'],
            ['key' => 'email', 'label' => 'البريد الإلكتروني', 'value' => 'sara@example.com', 'type' => 'email'],
            ['key' => 'q_budget', 'label' => 'ما ميزانيتك التقريبية؟', 'value' => 'من 5000 إلى 10000', 'type' => 'choice'],
            ['key' => 'q_channels', 'label' => 'Preferred channels', 'value' => ['Phone', 'WhatsApp'], 'type' => 'choice'],
            ['key' => 'consent', 'label' => 'أوافق على التواصل معي', 'value' => true, 'type' => 'checkbox'],
            ['key' => 'message', 'label' => 'رسالتك', 'value' => "أحتاج شعارًا جديدًا.\nوبطاقات أعمال.", 'type' => 'textarea'],
        ],
        'websiteId' => '01JSITE0000000000000000000',
        'createdAt' => CarbonImmutable::parse('2026-12-28 08:42:00', 'UTC'),
        'locale' => 'ar',
        ...$overrides,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function newLeadMailFor(string $locale, array $overrides = []): NewLeadMail
{
    return (new NewLeadMail(newLeadMailSummary($overrides), 'Sara Studio', 'Africa/Cairo'))->locale($locale);
}

it('writes the email in English with the form type, contact, answers and a link to the lead', function (): void {
    $mail = newLeadMailFor('en');
    $html = $mail->render();

    expect($mail->envelope()->subject)->toBe('Service request: سارة أحمد');
    $mail->assertSeeInOrderInHtml([
        'New lead',
        'Form', 'Service request',
        'Website', 'Sara Studio',
        'Received', 'December 28, 2026 10:42 AM',
        'Contact details',
        'Name', 'سارة أحمد',
        'Email', 'sara@example.com',
        'Phone', '010 1234 5678',
        'Form answers',
        'ما ميزانيتك التقريبية؟', 'من 5000 إلى 10000',
        'Preferred channels', 'Phone, WhatsApp',
        'أوافق على التواصل معي', 'Yes',
        'رسالتك', 'أحتاج شعارًا جديدًا.<br>وبطاقات أعمال.',
        'Open the lead',
    ], false);
    expect($html)->toContain('dir="ltr"')
        ->toContain('href="'.route('leads.show', '01JLEAD0000000000000000000').'"')
        ->not->toContain('البريد الإلكتروني');
});

it('writes the email in Arabic, right to left', function (): void {
    $mail = newLeadMailFor('ar');
    $html = $mail->render();

    expect($mail->envelope()->subject)->toBe('طلب خدمة: سارة أحمد')
        ->and($html)->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="ar" dir="rtl">')
        ->toContain('<body dir="rtl"')
        ->toContain('align="right"')
        ->toContain('عميل محتمل جديد')
        ->toContain('إجابات النموذج')
        ->toContain('فتح العميل المحتمل')
        ->toContain('نعم')
        ->toContain('Phone، WhatsApp');
});

it('lists each answer as "label: value" in the plain-text part', function (): void {
    $mail = newLeadMailFor('en');

    $mail->assertSeeInOrderInText(['Service request', 'Sara Studio', 'ما ميزانيتك التقريبية؟: من 5000 إلى 10000', 'Preferred channels: Phone, WhatsApp']);
});

it('falls back to "Visitor" and the message when the lead has no name or answers', function (): void {
    $mail = newLeadMailFor('en', ['contactName' => null, 'answers' => [], 'formType' => null]);

    expect($mail->envelope()->subject)->toBe('New lead: Visitor');
    $mail->assertSeeInOrderInHtml(['Message', 'أحتاج شعارًا جديدًا.']);
});

it('cuts long answers to a preview', function (): void {
    $mail = newLeadMailFor('en', ['answers' => [['key' => 'message', 'label' => 'Message', 'value' => str_repeat('a', 2000), 'type' => 'textarea']]]);

    $mail->assertSeeInHtml(str_repeat('a', 500).'...')
        ->assertDontSeeInHtml(str_repeat('a', 501));
});

it('escapes visitor text and never reads it as Markdown', function (): void {
    $mail = newLeadMailFor('en', [
        'contactName' => '<b>Sara</b>',
        'answers' => [
            ['key' => 'message', 'label' => '<i>Label</i>', 'value' => "<script>alert('x')</script>\n\n# Heading\n**bold** [click](https://evil.example) <https://evil.example>", 'type' => 'textarea'],
        ],
    ]);
    $html = $mail->render();

    expect($html)->not->toContain('<script>')
        ->not->toContain('<b>Sara</b>')
        ->not->toContain('<i>Label</i>')
        ->not->toContain('<strong>bold</strong>')
        ->not->toContain('<h1>Heading</h1>')
        ->not->toContain('href="https://evil.example"')
        ->toContain("&lt;script&gt;alert('x')&lt;/script&gt;<br><br># Heading<br>**bold** [click](https://evil.example) &lt;https://evil.example&gt;")
        ->toContain('&lt;b&gt;Sara&lt;/b&gt;');
});
