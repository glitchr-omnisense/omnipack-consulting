<?php

namespace Base\Consulting\Controller\Admin\QuoteRequest;

use Base\Consulting\Entity\QuoteRequest;
use Base\Consulting\Enum\QuoteStatus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A quote request marked (answered, archived): said, then back where the button was (the dashboard's widget, or the list).
 */
trait MarksQuoteRequest
{
    private function mark(Request $request, string $entityId, QuoteStatus $status): Response
    {
        /** @var QuoteRequest $quote */
        $quote = $this->findEntity($entityId);
        $quote->setStatus($status);
        $this->unitOfWork()->flush();
        $this->addFlash('success', $this->translator?->trans('admin.quote.flash.'.$status->value, ['name' => $quote->getName()], 'consulting') ?? $status->value);
        $back = (string) $request->headers->get('referer');

        return '' !== $back && parse_url($back, \PHP_URL_HOST) === $request->getHost() ? $this->redirect($back) : $this->redirectToIndex();
    }
}
