# sergiumhi/rules

Opinionated **Laravel + PHPStan** code rules and a shared **Pint** config, packaged so you can
drop them into any project with one `composer require`.

**Why this exists:** the point of this package is to give AI coding agents (and humans) a
**constant, machine-checked feedback loop**. Instead of trusting the model's own memory of the
conventions, every change is verified by running `pint` + `phpstan` — the rules are the source of
truth, not the model. The agent writes code, runs the tools, reads the failures, and fixes them
until the checks pass. Convergence comes from feedback, not guesswork.

The package ships:

- **28 custom PHPStan rules** (controllers, services, models, data objects, enums, general),
  auto-registered through `extra.phpstan.includes`.
- A **Pint** config (`resources/pint.json`).
- A starter **`phpstan.neon`** for the consuming app (`resources/phpstan.neon.stub`).
- A **`code-rules.md`** context doc (`resources/code-rules.md`) — the human/AI-readable
  conventions behind the rules. It is broader than what CI enforces: it also documents
  Mailables, Jobs, Migrations, method line limits, naming, array PHPDoc, and `DateTimeHelper`
  usage, which are guidance only (no PHPStan rule backs them).

> ⚠️ **Conventions are hardcoded.** The rules match by namespace prefix, so the consuming app
> must use the standard layout:
> `App\Http\Controllers`, `App\Services` (+ `App\Services\BaseService`),
> `App\Data\BaseData\BaseData`, `App\Models`, and `App\Exceptions\ApiException`.
> If your app uses different namespaces, the relevant rules simply won't fire.

## The feedback loop

LLMs drift. They hallucinate conventions, half-remember the right pattern, and state wrong code with
full confidence — and confidence is not verification. This package closes that gap by turning the
conventions into **CI-enforced checks**, so an agent (or contributor) gets a hard pass/fail signal
instead of a guess.

The loop is deliberately simple — after **every** PHP change:

```bash
composer pint      # auto-format
composer phpstan   # static analysis — fix ALL new errors before moving on
```

Write code → format → analyse → fix every new error → only then is the work done. Because the rules
fail CI, there's no way to "trust the model" past the checks: the code either conforms or it doesn't.
This is the same instruction baked into `resources/code-rules.md`, so the agent reading that doc and
the CI pipeline enforce the exact same contract.

## Requirements

- PHP `^8.3 || ^8.4 || ^8.5`
- `larastan/larastan ^3`, `phpstan/phpstan ^2`, `phpstan/phpstan-strict-rules ^2`
  (installed automatically as dependencies)

## Installation

```bash
composer require --dev sergiumhi/rules phpstan/extension-installer
```

`phpstan/extension-installer` lets the rules register automatically. Without it, add this to your
app's `phpstan.neon` instead:

```neon
includes:
    - vendor/sergiumhi/rules/extension.neon
```

## Setup in the consuming app

### PHPStan

Publish the starter config (optional — skip if you already have a `phpstan.neon`):

```bash
php artisan vendor:publish --tag=code-rules-phpstan
```

Then run:

```bash
vendor/bin/phpstan analyse
```

The rules auto-load via the extension installer. You can delete any `services:` block and the
`App\PhpStan\Rules` `autoload-dev` entry from a project that previously had these rules inline —
keep only your own `parameters:` (paths, level, larastan settings).

### Pint

Publish the config to your project root:

```bash
php artisan vendor:publish --tag=code-rules-pint
vendor/bin/pint
```

Or run it straight from the vendor path without publishing:

```bash
vendor/bin/pint --config vendor/sergiumhi/rules/resources/pint.json
```

### Context doc (for humans & AI agents)

Publish the conventions doc into the app's `context/` directory:

```bash
php artisan vendor:publish --tag=code-rules-context
```

This drops `context/code-rules.md` — the agent's standing instruction set. Point your AI agent /
contributors at it before writing PHP: it tells them to read the rules first **and** to run
`composer pint` + `composer phpstan` after every change, so they verify against the tools rather
than relying on their own knowledge.

Handy composer scripts:

```json
{
    "scripts": {
        "lint": "pint --config vendor/sergiumhi/rules/resources/pint.json",
        "analyse": "phpstan analyse"
    }
}
```

## Included rules

| Group       | Rules |
|-------------|-------|
| Controllers | MustExtendBaseController, ClassHasRouteAttribute, PublicMethodHasRouteAttribute, MethodReturnType, MethodParameter, NoEloquentCall, ConstructorOnlyServices, PhpDocOnlyThrows, ClassNameSuffix |
| Services    | MustBeReadonly, MustExtendBaseService, NoEloquentDirectStaticCall, ThrowsOnlyApiException, NoControllerDependency, PhpDocOnlyThrows, ClassNameSuffix |
| Models      | DeclaresKeyMetadata, HidesIntegerPk, ScopeHasAttribute, HasPublicIdRequiresPrefix _(ModelHasMixinBuilderDoc ships disabled)_ |
| Data        | RequestDataMustExtendBaseData, ResponseDataMustExtendBaseData |
| Enum        | EnumClassNameSuffix, StringEnumCasesAlphabetical |
| Jobs        | MustImplementShouldQueue, DeclaresRetryConfig (`$timeout`/`$tries`/`$backoff`) |
| Mail        | MustExtendBaseMailable, DeclaresRequiredMethods (envelope/content/attachments/headers) |
| Structure   | NoRepositories (`app/Repositories/` forbidden) |
| General     | ClosureShouldBeStatic, NoDebugFunctionCall, NoExitOrDie, MethodLineLimit (controllers ≤30, services ≤60) |

## License

MIT
