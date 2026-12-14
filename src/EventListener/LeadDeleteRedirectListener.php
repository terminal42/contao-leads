<?php

declare(strict_types=1);

namespace Terminal42\LeadsBundle\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Fix the return URL when deleting lead records.
 *
 * @see https://github.com/terminal42/contao-leads/issues/188
 */
#[AsEventListener]
readonly class LeadDeleteRedirectListener
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();

        if (
            !$event->isMainRequest()
            || !$response instanceof RedirectResponse
            || 'contao_backend' !== $request->attributes->get('_route')
            || 'lead' !== $request->query->get('do')
            || 'tl_lead' !== $request->query->get('table', 'tl_lead')
            || !\in_array($request->query->get('act'), ['delete', 'deleteAll'], true)
            || 0 >= ($formId = $request->query->getInt('form'))
        ) {
            return;
        }

        [$target, $query] = array_pad(explode('?', $response->getTargetUrl(), 2), 2, '');
        parse_str($query, $parameters);

        // Contao builds the return URL from its DCA trail, which drops the form parameter.
        if (
            $target !== $this->urlGenerator->generate('contao_backend', [], UrlGeneratorInterface::ABSOLUTE_URL)
            || 'lead' !== ($parameters['do'] ?? null)
            || 'tl_lead' !== ($parameters['table'] ?? 'tl_lead')
            || array_diff_key($parameters, array_flip(['do', 'table', 'popup', 'picker']))
        ) {
            return;
        }

        $response->setTargetUrl($response->getTargetUrl().'&form='.$formId);
    }
}
