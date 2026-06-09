# Code Rules

> Read this file before writing or modifying any PHP. All rules below are enforced by PHPStan/Larastan
> custom rules — violations will fail CI.

## After every PHP change

Always run inside Docker before considering work done:

```bash
docker exec backend-app composer pint      # auto-format
docker exec backend-app composer phpstan   # static analysis — fix all new errors
```

Never add suppressions to `phpstan-baseline.neon` unless explicitly instructed.

---

## Controllers (`app/Http/Controllers/`)

- Class name must end with `Controller`
- Must extend `BaseController`
- Class must have `#[Route(uri: '...')]` attribute (sets the route prefix)
- Every public method must have a `#[Route]` attribute
- Return type: `void` or a `BaseData` subclass — never primitives, never `ApiResponseData` directly
- Parameters: must be typed; only `Request`, a `BaseData` subclass, or a `BaseService` subclass allowed
- Constructor: only `private readonly SomeService $someService` injections — no other dependencies
- No Eloquent calls of any kind — all DB access belongs in the service
- Do NOT catch exceptions — let `ApiException` propagate to the global handler in `bootstrap/app.php`
- PHPDoc: `@throws ApiException` only — never `@param` or `@return` (types cover those)
- **Each method: 20–30 lines max.** If a method grows beyond that, the logic belongs in the service.

```php
#[Route(uri: 'company')]
class CompanyController extends BaseController
{
    public function __construct(private readonly CompanyService $companyService) {}

    /**
     * @throws ApiException
     */
    #[Route(uri: 'search')]
    public function search(CompanySearchRequest $requestData): CompanyBaseData
    {
        return $this->companyService->search($requestData);
    }

    #[Route(uri: 'details', middleware: ['auth:sanctum'])]
    public function details(CompanyDetailsRequest $requestData): CompanyDetailsBaseData
    {
        return $this->companyService->getDetails($requestData);
    }
}
```

---

## Services (`app/Services/`)

- Class name must end with `Service`
- Must be declared `readonly class` and extend `BaseService`
- Always start queries with `Model::query()` — the following static shortcuts are **forbidden**:
  `where`, `find`, `get`, `all`, `paginate`, `count`, `join`, `select`, `orderBy`, `groupBy`,
  `having`, `limit`, `offset`, `first`, `firstOrFail`, `findOrFail`, `create`, `update`,
  `delete`, `insert`, `upsert`, `updateOrCreate`, `firstOrCreate`, `withTrashed`, `onlyTrashed`,
  `whereHas`, `with`, `without`, `load`

  ```php
  // correct
  $onrcCompanies = OnrcCompany::query()
      ->select(['cui', 'name', 'euid', 'reg_com', 'type', 'status_text'])
      ->with(['caenCompanies.caen', 'euBranches', 'legalRepresentatives'])
      ->whereIn('cui', $cuis)
      ->get()
      ->groupBy('cui');

  // forbidden
  $onrcCompanies = OnrcCompany::whereIn('cui', $cuis)->get();
  ```

- Only throw `ApiException` (or subclasses) — never plain `\Exception`, `\RuntimeException`, etc.
  Re-throws (`throw $e`) are exempt.
- Add `->withSentry([...])` only for unexpected/edge-case errors admins should know about — not for
  normal user-facing validation failures.
- Must not import any class from `App\Http\Controllers\*`
- **No repositories** — do not create `app/Repositories/` classes. Query models directly using scopes
  defined with `#[Scope]` on the model.
- PHPDoc on public/protected methods: `@throws` only — never `@param` or `@return`
- **Each method: 60 lines max.** Extract private helper methods when logic grows beyond that.

  ```php
  readonly class InvoiceService extends BaseService
  {
      /**
       * @throws ApiException
       */
      public function generate(InvoiceGenerateRequest $requestData): InvoiceBaseData
      {
          $company = $this->resolveCompany($requestData->companyCui);
          $lineItems = $this->buildLineItems($requestData->items);
          $invoiceRecord = $this->persistInvoice($company, $lineItems, $requestData);

          return InvoiceBaseData::fromModel($invoiceRecord);
      }

      private function resolveCompany(string $cui): OnrcCompany
      {
          $onrcCompany = OnrcCompany::query()->byCui($cui)->first();

          if ($onrcCompany === null) {
              throw new ApiException('Compania nu a fost găsită');
          }

          return $onrcCompany;
      }

      /** @param list<InvoiceItemData> $items */
      private function buildLineItems(array $items): array { ... }
  }
  ```

- **Variable names must match the concept they hold exactly** — no abbreviations, no `$data`,
  `$result`, `$item`, `$obj`. Use descriptive names: `$onrcCompany`, `$emailRecord`, `$accessToken`,
  `$invoiceLineItems`.

---

## Models (`app/Models/`)

- Must declare all four properties explicitly:
  ```php
  protected $primaryKey = 'id';
  protected $keyType = 'int';
  public $incrementing = true;
  protected $table = 'table_name';
  ```

- Class PHPDoc must list every column as `@property` (including `$id`, `$created_at`, `$updated_at`),
  closed with `@mixin Builder<ModelClass>`:
  ```php
  /**
   * @property int $id
   * @property string $public_id
   * @property string $from_address
   * @property string $to_address
   * @property string $subject
   * @property EmailStatusEnum $status
   * @property int $created_by
   * @property DateTimeInterface|null $sent_at
   * @property DateTimeInterface|null $created_at
   * @property DateTimeInterface|null $updated_at
   *
   * @mixin Builder<Email>
   */
  class Email extends Model
  ```

- Scope methods (protected, first parameter typed as `Builder`) must carry `#[Scope]` and a
  `/** @param Builder<static> $query */` PHPDoc immediately above the attribute:
  ```php
  /** @param Builder<static> $query */
  #[Scope]
  protected function byExternalId(Builder $query, string $externalId): void
  {
      $query->where('external_id', $externalId);
  }
  ```

- Relationships must have a PHPDoc with `$this` as the second generic argument:
  ```php
  /**
   * @return HasMany<EmailLog, $this>
   */
  public function logs(): HasMany
  {
      return $this->hasMany(EmailLog::class);
  }

  /**
   * @return BelongsTo<User, $this>
   */
  public function createdBy(): BelongsTo
  {
      return $this->belongsTo(User::class, 'created_by');
  }
  ```

- If using `HasPublicId` trait, must declare `protected string $publicIDPrefix = '...'`
- `protected $fillable` — list all writable columns explicitly; never use `$guarded`
- `protected function casts(): array` — cast enum columns to their enum class, cast datetime columns
  to `'datetime'`; do not cast `timestamps()` columns (auto-handled)
- **Auto-UUID** — models with a `uuid` column auto-generate UUIDv7 in `boot()` via
  `Str::uuid7()->toString()` if empty
- **Auto-actor** — if the model records who created it (e.g. `uploaded_by`, `created_by`), auto-set
  from `Auth::id()` in `boot()` if empty
- **Soft deletes** — add `use SoftDeletes;` + `@property DateTimeInterface|null $deleted_at` in
  PHPDoc; do NOT add `deleted_at` to `$fillable`

### Migrations

- Named `YYYY_MM_DD_NNNNNN_description.php` (6-digit sequence, not timestamp)
- Use `$table->foreignId('col')->constrained('table')->cascadeOnDelete()` for FKs that should cascade
- Use `->restrictOnDelete()` when the parent uses soft deletes (hard delete should be blocked if rows
  reference it)
- Soft-delete column added via `$table->softDeletes()` / removed via `$table->dropSoftDeletes()`
- Avoid SQL reserved keywords as column names (e.g. use `from_address`/`to_address` instead of
  `from`/`to`)

---

## Data classes (`app/Data/`)

- Classes whose name ends with `Request` must extend `BaseData`
- Classes whose name ends with `BaseData` (except the abstract root `BaseData` itself) must extend `BaseData`

---

## Enums (`app/Enum/`)

- Enum name must end with `Enum`
- In a **string-backed** enum, cases must be declared in alphabetical order by case name:
  ```php
  enum EmailStatusEnum: string
  {
      case BOUNCED = 'bounced';
      case DELIVERED = 'delivered';
      case DISPATCHED = 'dispatched';
      case FAILED = 'failed';
      case PENDING = 'pending';
      case SENT = 'sent';
  }
  ```

---

## Mailables (`app/Mail/`)

- Must extend `BaseMailable`
- Must define all four methods — `envelope()`, `content()`, `attachments()`, `headers()` — even when
  attachments and headers are empty:

  ```php
  class WelcomeEmail extends BaseMailable
  {
      public function __construct(
          public User $user,
      ) {
          parent::__construct($user->email, (int) $user->getKey());
      }

      public function envelope(): Envelope
      {
          return new Envelope(
              from: new Address('notificare@billance.ro', 'Billance'),
              to: [$this->toAddress],
              cc: [],
              bcc: [],
              replyTo: [],
              subject: 'Bun venit la Billance',
              tags: [],
              metadata: []
          );
      }

      public function content(): Content
      {
          return new Content(view: 'emails.welcome', with: ['user' => $this->user]);
      }

      /** @return list<Attachment> */
      public function attachments(): array
      {
          return [];
      }

      public function headers(): Headers
      {
          return new Headers(messageId: null, references: [], text: []);
      }
  }
  ```

---

## Jobs (`app/Jobs/`)

- Must implement `ShouldQueue`
- Must always declare `$timeout`, `$tries`, and `$backoff`. Adjust `$timeout` and `$tries` to the
  job's actual needs; `$backoff` default is `[1, 5, 10]`:

  ```php
  class SendNotificationJob implements ShouldQueue
  {
      use Queueable;

      public int $timeout = 60;
      public int $tries = 3;
      public array $backoff = [1, 5, 10];

      public function __construct(private readonly int $userId) {}

      public function handle(): void
      {
          // ...
      }
  }
  ```

---

## General rules (all files)

**Array PHPDoc** — every method that declares or returns an array must have a PHPDoc specifying the
type. Use `array<KeyType, ValueType>` for maps and `list<Type>` for sequential arrays:
```php
/** @return list<Attachment> */
public function attachments(): array { return []; }

/** @param array<string, int> $fieldMap */
private function processMap(array $fieldMap): void { ... }

/** @return array<string, OnrcCompany> */
private function groupByCui(Collection $companies): array { ... }
```

**Date/time formats** — never hardcode format strings. Always use `DateTimeHelper` constants
(`app/Http/Helpers/DateTimeHelper.php`):
```php
use App\Http\Helpers\DateTimeHelper;

$date->format(DateTimeHelper::DATE_FORMAT);           // 'Y-m-d'
$date->format(DateTimeHelper::TIME_FORMAT);           // 'H:i:s'
$date->format(DateTimeHelper::DATE_TIME_FORMAT);      // 'Y-m-d H:i:s'
$date->format(DateTimeHelper::MICROTIME_FORMAT);      // 'H:i:s.u'
$date->format(DateTimeHelper::DATE_MICROTIME_FORMAT); // 'Y-m-d H:i:s.u'
```

**Forbidden debug calls** — never leave debugging helpers in committed code. Banned:
`var_dump`, `var_export`, `print_r`, `dd`, `dump`, and `die()` / `exit()`.

**Static closures** — if a closure does not reference `$this`, declare it `static`:
```php
$items->map(static fn (Item $item) => $item->name);

array_map(static function (int $id) use ($emailId): array {
    return ['email_id' => $emailId, 'file_id' => $id];
}, $fileIds);
```
