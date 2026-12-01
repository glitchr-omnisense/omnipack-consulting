<?php

namespace Base\Consulting\Controller\Admin\QuoteRequest;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Consulting\Controller\Admin\Crud\QuoteRequestCrudController;
use Base\Consulting\Enum\QuoteStatus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

#[CrudAction('/{entityId}/archive', crud: QuoteRequestCrudController::class)]
final class Archive extends AbstractCrudAction
{
    use MarksQuoteRequest;

    public function __construct(private readonly ?TranslatorInterface $translator = null)
    {
    }

    public function __invoke(Request $request, string $entityId): Response
    {
        return $this->mark($request, $entityId, QuoteStatus::ARCHIVED);
    }
}
