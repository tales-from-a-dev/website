<?php

declare(strict_types=1);

namespace App\Tests\Integration\Experience\Ui\Controller\Dashboard;

use App\Experience\Domain\Enum\ExperiencePositionEnum;
use App\Experience\Domain\Enum\ExperienceTypeEnum;
use App\Experience\Test\Factory\ExperienceFactory;
use App\User\Test\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Zenstruck\Browser\Test\HasBrowser;

final class NewControllerTest extends WebTestCase
{
    use HasBrowser;

    public function testItCanViewExperienceNewPage(): void
    {
        $user = UserFactory::createOne();

        self::ensureKernelShutdown();

        $translator = self::getContainer()->get(TranslatorInterface::class);

        $this->browser()
            ->actingAs($user)
            ->visit('/dashboard/experience/new')
            ->assertAuthenticated($user)
            ->assertSuccessful()
            ->assertSeeIn('head title', \sprintf(
                '%s | %s',
                $translator->trans('dashboard.experience.new.title.page'),
                $translator->trans('app.meta.title')
            ));
    }

    public function testItCanNotViewExperienceNewPage(): void
    {
        $this->browser()
            ->interceptRedirects()
            ->visit('/dashboard/experience/new')
            ->assertRedirectedTo('/dashboard/login');
    }

    public function testItCanCreateExperience(): void
    {
        $user = UserFactory::createOne();

        self::ensureKernelShutdown();

        $translator = self::getContainer()->get(TranslatorInterface::class);

        $this->browser()
            ->actingAs($user)
            ->visit('/dashboard/experience/new')
            ->fillField('experience_company', 'Facebook')
            ->fillField('experience_website', 'https://facebook.com')
            ->selectField('experience_type', ExperienceTypeEnum::PermanentContract->value)
            ->selectField('experience_position', ExperiencePositionEnum::BackendDeveloper->value)
            ->fillField('experience_technologies', 'Symfony, Stimulus, Turbo, Tailwind CSS')
            ->fillField('experience_description', 'Awesome job')
            ->fillField('experience_period_from', \IntlDateFormatter::formatObject($startAt = new \DateTimeImmutable('today last year'), 'yyyy-MM-dd'))
            ->fillField('experience_period_to', \IntlDateFormatter::formatObject($endAt = new \DateTimeImmutable('today'), 'yyyy-MM-dd'))
            ->click('submit')
            ->assertSuccessful()
            ->assertSeeIn(
                'div[data-slot=alert-title]',
                $translator->trans(
                    id: 'experience.add.success',
                    domain: 'alert'
                )
            )
        ;

        $experience = ExperienceFactory::last();

        $this->assertSame('Facebook', $experience->company);
        $this->assertSame('https://facebook.com', $experience->website);
        $this->assertSame(ExperienceTypeEnum::PermanentContract, $experience->type);
        $this->assertSame(ExperiencePositionEnum::BackendDeveloper, $experience->position);
        $this->assertSame(['Symfony', 'Stimulus', 'Turbo', 'Tailwind CSS'], $experience->technologies);
        $this->assertSame('Awesome job', $experience->description);
        $this->assertSame($startAt->format(\DateTimeInterface::ATOM), $experience->startAt->format(\DateTimeInterface::ATOM));
        $this->assertSame($endAt->format(\DateTimeInterface::ATOM), $experience->endAt?->format(\DateTimeInterface::ATOM));
    }

    public function testItCanCreateExperienceWithoutTechnologies(): void
    {
        $user = UserFactory::createOne();

        self::ensureKernelShutdown();

        $this->browser()
            ->actingAs($user)
            ->visit('/dashboard/experience/new')
            ->fillField('experience_company', 'Facebook')
            ->selectField('experience_type', ExperienceTypeEnum::PermanentContract->value)
            ->selectField('experience_position', ExperiencePositionEnum::BackendDeveloper->value)
            ->fillField('experience_technologies', '')
            ->fillField('experience_period_from', '2024-01-01')
            ->click('submit')
            ->assertSuccessful()
        ;

        $this->assertSame([], ExperienceFactory::last()->technologies);
    }

    public function testItTriggerErrorsWithInvalidData(): void
    {
        $user = UserFactory::createOne();

        self::ensureKernelShutdown();

        $translator = self::getContainer()->get(TranslatorInterface::class);

        $formatter = new \IntlDateFormatter(\Locale::getDefault(), \IntlDateFormatter::MEDIUM, \IntlDateFormatter::SHORT, 'UTC');

        $this->browser()
            ->actingAs($user)
            ->visit('/dashboard/experience/new')
            ->fillField('experience_company', 'Facebook')
            ->selectField('experience_type', ExperienceTypeEnum::PermanentContract->value)
            ->selectField('experience_position', ExperiencePositionEnum::BackendDeveloper->value)
            ->fillField('experience_technologies', 'Symfony, Stimulus, Turbo, Tailwind CSS')
            ->fillField('experience_description', 'Awesome job')
            ->fillField('experience_period_from', \IntlDateFormatter::formatObject($startAt = new \DateTimeImmutable('today last year'), 'yyyy-MM-dd'))
            ->fillField('experience_period_to', \IntlDateFormatter::formatObject($startAt->modify('-2 days'), 'yyyy-MM-dd'))
            ->click('submit')
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertElementCount('div[id=experience_period_to_errors]', 1)
            ->assertSeeIn(
                'div[id=experience_period_to_errors]',
                $translator->trans(
                    id: 'This value should be greater than {{ compared_value }}.',
                    parameters: [
                        '{{ compared_value }}' => $formatter->format($startAt),
                    ],
                    domain: 'validators',
                )
            )
        ;
    }
}
