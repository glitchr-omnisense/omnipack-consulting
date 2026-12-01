# Changelog

## [3.0.0]

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2).

### Changed

- The quote requests' actions are pages of their own (omnipack/admin 2.2's `#[CrudAction]`):
  `Controller\Admin\QuoteRequest\Answered`, `Archive` (`MarksQuoteRequest`).
  `QuoteRequestCrudController::setTranslator()` is gone. Routes, addresses, tokens and permissions unchanged.
- `doctrine/orm`, `doctrine/doctrine-bundle` and `symfony/doctrine-bridge` leave `require` (they stay in
  `require-dev` for the Doctrine half of the suite). A site on Doctrine requires them itself, with
  `omnibridge/doctrine`; one on Eloquent requires `omnibridge/eloquent`. `omnisense/omnibase` `^7.2`,
  `omnibridge/symfony` `^3.2`.
- The quote request's offering is chosen with omnibase's `SelectType` (`criteria` and `order_by`: the visible,
  quotable offerings by position) in place of Symfony's `EntityType`: the public form's field is a select2 list now.
  `QuoteRequestType` takes no constructor argument any more.
- `Offering`'s uniqueness is `Base\Validator\Constraints\UniqueEntity` in place of Symfony's (doctrine-bridge).
- `consulting_offerings()` catches `Base\Database\Exception\TableNotFound` alone (DBAL's exception no longer named).
- Tested without Doctrine: `tests/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's
  namespaces absent, makes the schema with `omnibridge:schema:create` and writes and reads through its repositories.

## 2.0.0

omnibase/consulting: the offerings of a consultant and the quote requests they receive - on omnisense/omnibase 7.0's agnostic repositories (the finder language), any persistence behind them.
