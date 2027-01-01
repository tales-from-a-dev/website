<?php

declare(strict_types=1);

namespace App\Tests\Integration\Contact\Ui\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Zenstruck\Browser\Test\HasBrowser;

final class ContactControllerTest extends WebTestCase
{
    use HasBrowser;

    protected function setUp(): void
    {
        self::getContainer()->get('cache.rate_limiter')->clear();

        self::ensureKernelShutdown();
    }

    public function testItCanViewContactPage(): void
    {
        $translator = self::getContainer()->get(TranslatorInterface::class);

        $this->browser()
            ->visit('/contact')
            ->assertSuccessful()
            ->assertSeeIn('[data-slot=card-description]', $translator->trans('website.index.section.contact.text'))
        ;
    }

    public function testItCanSendAMessage(): void
    {
        $this->browser()
            ->visit('/contact')
            ->fillField('contact_fullName', 'John Doe')
            ->fillField('contact_company', 'ACME Corp')
            ->fillField('contact_email', 'johndoe@example.com')
            ->fillField('contact_content', 'Hello World')
            ->click('submit')
            ->assertSuccessful()
        ;

        $this->assertQueuedMessageCount(1, 'async', SendEmailMessage::class);
        $this->assertQueuedMessageCount(1, 'async', SmsMessage::class);

        $handled = $this->consumeQueuedMessages('async');

        $this->assertSame(2, $handled);
        $this->assertQueuedMessageCount(0, 'async');
    }

    public function testItTriggerErrorsWithInvalidData(): void
    {
        $translator = static::getContainer()->get(TranslatorInterface::class);

        $this->browser()
            ->visit('/contact')
            ->fillField('contact_fullName', '')
            ->fillField('contact_email', 'johndoe@example')
            ->fillField('contact_content', '')
            ->click('submit')
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertSeeIn(
                'div[id=contact_fullName_errors]',
                $translator->trans(id: 'This value should not be blank.', domain: 'validators')
            )
            ->assertSeeIn(
                'div[id=contact_email_errors]',
                $translator->trans(id: 'This value is not a valid email address.', domain: 'validators')
            )
            ->assertSeeIn(
                'div[id=contact_content_errors]',
                $translator->trans(id: 'This value should not be blank.', domain: 'validators')
            )
        ;
    }

    public function testItRejectsTooManyMessages(): void
    {
        $translator = self::getContainer()->get(TranslatorInterface::class);

        $browser = $this->browser();
        foreach (['/contact', '/fr/contact'] as $path) {
            $browser
                ->visit($path)
                ->click('submit')
                ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ;
        }

        $browser
            ->visit('/contact')
            ->fillField('contact_fullName', 'John Doe')
            ->fillField('contact_email', 'johndoe@example.com')
            ->fillField('contact_content', 'Hello World')
            ->click('submit')
            ->assertStatus(Response::HTTP_TOO_MANY_REQUESTS)
            ->assertSeeIn(
                '[data-slot=alert-title]',
                $translator->trans(id: 'contact.send.rate_limited', domain: 'alert')
            )
            ->assertFieldEquals('contact_content', 'Hello World')
        ;

        $this->assertQueuedMessageCount(0, 'async');
    }
}
