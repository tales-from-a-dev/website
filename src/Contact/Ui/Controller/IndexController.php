<?php

declare(strict_types=1);

namespace App\Contact\Ui\Controller;

use App\Contact\Domain\Enum\ContactRouteNameEnum;
use App\Contact\Infrastructure\State\Processor\SendContactProcessor;
use App\Contact\Ui\Form\Data\ContactDto;
use App\Contact\Ui\Form\Type\ContactType;
use App\Shared\Domain\Enum\AlertStatusEnum;
use App\Shared\Domain\Enum\SharedRouteNameEnum;
use App\Shared\Ui\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route(
    path: '/',
    name: 'index',
    methods: [
        Request::METHOD_GET,
        Request::METHOD_POST,
    ]
)]
#[RateLimit(
    limiter: 'contact',
    key: static function (array $arguments, Request $request): string {
        $ip = $request->getClientIp();

        return null === $ip ? 'unknown' : IpUtils::anonymize($ip, 0, 8);
    },
    methods: Request::METHOD_POST,
)]
final class IndexController extends AbstractController
{
    public function __construct(
        private readonly SendContactProcessor $processor,
    ) {
    }

    public function __invoke(
        Request $request,
        ?RateLimitExceededException $rateLimitExceeded = null,
    ): Response {
        $form = $this->createContactForm();
        $form->handleRequest($request);

        if (null !== $rateLimitExceeded) {
            $this->addAlert(
                status: AlertStatusEnum::Error,
                message: 'contact.send.rate_limited',
            );

            $isStream = TurboBundle::STREAM_FORMAT === $request->getPreferredFormat();
            if ($isStream) {
                $request->setRequestFormat(TurboBundle::STREAM_FORMAT);
            }

            return $this->renderBlock('app/website/contact/index.html.twig', $isStream ? 'update' : 'new', [
                'form' => $form,
            ], new Response(status: Response::HTTP_TOO_MANY_REQUESTS));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $success = $this->processor->process($form->getData());

            $this->addAlert(
                status: $success ? AlertStatusEnum::Success : AlertStatusEnum::Error,
                message: $success ? 'contact.send.success' : 'contact.send.error',
            );

            if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
                $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

                return $this->renderBlock('app/website/contact/index.html.twig', 'update', [
                    'form' => $this->createContactForm(),
                ]);
            }

            return $this->redirectToRoute(route: SharedRouteNameEnum::WebsiteIndex->value, status: Response::HTTP_SEE_OTHER);
        }

        return $this->renderBlock('app/website/contact/index.html.twig', 'new', [
            'form' => $form,
        ]);
    }

    /**
     * @return FormInterface<ContactDto|null>
     */
    private function createContactForm(): FormInterface
    {
        return $this->createForm(type: ContactType::class, options: [
            'action' => $this->generateUrl(ContactRouteNameEnum::WebsiteContact->value),
            'method' => Request::METHOD_POST,
        ]);
    }
}
