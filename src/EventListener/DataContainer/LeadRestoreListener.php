<?php

declare(strict_types=1);

namespace Terminal42\LeadsBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Symfony\Component\HttpFoundation\RequestStack;

#[AsHook('loadDataContainer')]
readonly class LeadRestoreListener
{
    public function __construct(private RequestStack $requestStack)
    {
    }

    public function __invoke(string $table): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if (
            'tl_lead' === $table
            && 'contao_backend' === $request?->attributes->get('_route')
            && 'undo' === $request->query->get('do')
        ) {
            $GLOBALS['TL_DCA'][$table]['config']['closed'] = false;
        }
    }
}
