# LoggingContext
Checks if logging works as expected. 
Uses a MockLogger under the hood.
Is independent of monolog as it's using the PSR Logger.

## Then
### `Then the log contains a(n) <level> entry <text>`
Check if the given message wit the given severity exists.
Can optionally also check for the logging context via table (or JSON/YAML).

Every row must match. Keys are paths into the context (`extra.request_id`, `items.0.name`), so nested arrays only need to contain the given paths.
A logged exception exposes `class`, `message`, `code` and `previous`, dates are compared in ISO 8601 (`2020-01-02T03:04:05+01:00`), enums by value or name.
Override `normalizeContextValue()` to expose other objects.
Strings are compared against the value cast to string, so ids logged as int match, and support regex with `~`.
Booleans match `1`/empty as string, use `TRUE`/`FALSE` to compare them typed.
`NULL`, `TRUE`, `FALSE`, `(int) 1` and `(float) 1.0` compare typed, so `(int) 1` matches neither the string `"1"` nor the float `1.0`.

JSON/YAML top-level keys are compared like table rows. Nested arrays are checked like in the JsonContext: the context must contain the given structure, lists in any order, values compared strictly.

```gherkin
Then the log contains an error entry "Cannot load location"
  | exception.class   | Ibexa\Core\Base\Exceptions\NotFoundException |
  | exception.message | ~Could not find 'Location'.*                   |
  | locationId        | 42                                             |
  | extra.request_id  | abc                                            |
```

Behat turns `\n` in a table cell into a line break, which breaks class names with a namespace segment starting with `n`.
Prefix such values with `(string)` and escape their backslashes:
```gherkin
  | exception.class | (string) App\\notification\\SendFailed |
```
