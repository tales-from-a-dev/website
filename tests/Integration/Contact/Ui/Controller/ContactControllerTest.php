<?php

declare(strict_types=1);

namespace App\Tests\Integration\Contact\Ui\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Zenstruck\Browser\Test\HasBrowser;
use Zenstruck\Messenger\Test\InteractsWithMessenger;

final class ContactControllerTest extends WebTestCase
{
    use HasBrowser;
    use InteractsWithMessenger;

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

        $this->transport('async')
            ->queue()
                ->assertNotEmpty()
                ->assertContains(SendEmailMessage::class, 1)
                ->assertContains(SmsMessage::class, 1)
            ->back()
            ->process()
            ->dispatched()
                ->assertContains(SendEmailMessage::class, 1)
                ->assertContains(SmsMessage::class, 1)
            ->back()
            ->acknowledged()
                ->assertContains(SendEmailMessage::class, 1)
                ->assertContains(SmsMessage::class, 1)
            ->back()
            ->rejected()
                ->assertEmpty()
            ->back()
            ->reset()
        ;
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
}
