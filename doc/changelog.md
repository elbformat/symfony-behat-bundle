# Changelog

## v1.9.0

### Features
* Config option `elbformat_symfony_behat.replace_logger` (default `true`, the previous behaviour). Set it to `false` to keep monolog, so channels and processors apply, and record through the new `TestLoggerHandler`. See [LoggingContext](context/LoggingContext.md).
* LoggingContext: `the <channel> log ...` steps only check entries of that monolog channel. Entries logged without monolog still match every channel.

## v1.8.0

### Fixes
* LoggingContext: Every row of the context table is checked. Before, the first matching row ended the check, so scenarios with a wrong later row passed. Such scenarios fail now.
* LoggingContext: A table cell that is no valid JSON array fails the step with the differing path, instead of throwing a `JsonException`.

### Features
* LoggingContext: Table keys are paths into the context (`extra.request_id`, `items.0.name`), so nested arrays only need to contain the given paths, instead of matching as a whole.
* LoggingContext: A logged exception can be checked via `exception.class`, `exception.message`, `exception.code` and `exception.previous`. Dates (ISO 8601) and enums (value or name) can be checked too.
* LoggingContext: Typed values (`NULL`, `TRUE`, `(int) 1` in tables, non-string scalars in JSON/YAML) match now, strictly by type. Before, they never matched.
* LoggingContext: Nested arrays in JSON/YAML step data only need to be contained in the context, like in the JsonContext, instead of matching as a whole. Top-level strings are still compared as string with regex support.
* LoggingContext: When an entry with the message exists but its context differs, the error names the differing path.

## v1.7.2

### Change
* Allow webmozart/assert ^1.12 again, besides ^2.5, so the bundle can be installed next to Ibexa 4.x, which requires 1.x. The test matrix covers both.

## v1.7.1

### Change
* PostCheckInterface: add the whole objekt as second parameter, to do something like checking the password (which requires the user itself)


## v1.7.0

### BC Breaks
* AbstractDatabaseContext: convertAssertionValue() has now other parameters
* AbstractDatabaseContext: mapTableValue() was renamed to convertCreationValue()
* AbstractDatabaseContext: getTypeOfProperty() was removed in favor of a PropertyTypeExtractor service
* AbstractDatabaseContext: got an extra constructor argument.

### Fixes
* Matrix build now really with different symfony versions

### Features
* AbstractDatabaseContext: Added PostChecks. (see beneath)
* NestedMapTrait: assertNestedMapValue() method

### Improvements
* AbstractDatabaseContext: PropertyType resolving lazy and cached
* AbstractDatabaseContext: Use symfony property-info component to guess the type of the property

### Deprecations
* Table syntax "false" and "true" -> use more generic FALSE and TRUE instead

### Post Checks
In this version we added a mechanism for post checks. 
They are needed, when findOneBy cannot do the job for us, e.g. in arrays or when regex matching.
For this we have a PostCheckInterface and two implementations, that are used for array and regex comparison.

## v1.6.1
* Fix: MailerContext: Fixed the e-mail is being sent from to use "from" instead of "sender". 
* Fix: Browser/State: Empty cookies are now being deleted.

## v1.6.0

### Fixes
* DateContext: Wrong runtime, when date was mocked

### Improvements
* AbstractDatabaseContext: Allow string identifiers for `AbstractDatabaseContext::createRelation() and assertCollectionContains()`
* AbstractDatabaseContext: Allow resolving entities by FQN (`App\\DifferentFolder\\MyEntity::1`)
* AbstractDatabaseContext: Allow Entity syntax (`MyEntity::1`) also in assertions instead of plain IDs
* LoggingContext: Allow regex comparison in text and scalar context 
* Added support for doctrine/orm 3.x

### Features
* AbstractDatabaseContext: PropertyAccess Syntax in tables like `[array][0]` or `values.first`
* AbstractDatabaseContext: Native support for `NULL`, `FALSE` and `TRUE` in tables
* AbstractDatabaseContext: Type casts in tables with `(int) 1` or `(float) 1.0`
* AbstractDatabaseContext: Allow using JSON or YAML instead of tables.
* DateContext: Added "When I wait :n second(s)" to DateContext. Use with care!
* LoggingContext: "the log does not contain any :level entries"
* LoggingContext: Allow different log handlers ("the xxx log contains...")
* MailerContext: `Then the e-mail has a (blind) carbon copy recipient :cc`

### Deprecations
* AbstractDatabaseContext: Please do not use json for array data anymore. Use the PropertyAccess syntax or JSON/YAML instead.

### Improved table and string handling
Whenever you used a table in your Context you can now use json/yaml as equivalent.
This is achieved by a trait (TableOrStringTrait) which by itself uses TableTrait and PyStringTrait.
As common data structure it introduces a new Type "NestedMap" which can be asserted with the NestedMapTrait.
As tables are not that feature-rich compared to json/yaml it got some improvements/conventions on keys and values:
* Keys are always parsed by symfony/property-access component to allow building deep map/list structures.
* Values have some common replacements and options for casting:
* * NULL -> `null`
* * FALSE -> `false`
* * TRUE -> `true`
* * (int) 1 -> `1`
* * (float) 1.0 -> `1.0`
* * (string) NULL -> `'NULL'`
* * \n -> line break
With that toolset you should not use JSON Syntax in tables anymore

## v1.5.13
* Feature: Symfony 7.4 & 8.1 compatibility
* Change: Moved from circleci to github-actions
* Feature: Improved test matrix (PHP 8.3 - 8.5, SF 5.4 - 8.1)

## v1.5.12
* Feature: Symfony 7.3 compatibility 

## v1.5.11
* Fix: Escaping of quotes in xpath expressions.

## v1.5.10
* Fix: Mailer deprecation warnings for implicit nullable parameter.
* Feature: Allow mailer to fail

## v1.5.9
* Fix: More deprecation warnings for implicit nullable parameter.

## v1.5.8
* Fix: Deprecation warning for implicit nullable parameter.

## v1.5.7
* Feature/Fix: Support json arrays in AbstractDatabaseContext  

## v1.5.6
* Feature: Testing with command inputs 

## v1.5.5
* Bugfix: Documentation and service definition for MockClientCallback to test APIs

## v1.5.4
* Bugfix: Remove data from the table, that has been consumed in the constructor
* Improvement: Use JSON to fill array values in AbstractDatabaseContext

## v1.5.3
* Improvement of output for found tags: Do not show more than 1 nested entry
* Use docker-compose for local setup
* CommandContext - Added shortcut "Then the command is successful"

## v1.5.2
* Fix TestLogger to be compatible with symfony 5.4 LTS.

## v1.5.1
* Bugfix: kernel not injected into JsonContext

## v1.5.0

### Restructuring BrowserContext
As the BrowserContext was getting more and more complex, it is now split into 4 Contexts, sharing the state:
* HttpContext - Basic request/response operations, including headers and redirects
* HtmlContext - Querying the DOM for Text/HTML
* FromContext - Testing, manipulating and submitting forms
* JsonContext - Json response checks for custom APIs

### Switching LoggingContext
The LoggingContext was formerly bound to monolog, which is not required in newer symfony applications.
Instead, we now have a PSR-compatible TestLogger that catches the logs and can be queried in behat.

### Improvements to HttpContext
* Allow adding HTTP headers to `When I send ... request to ...`
* Allow non-rfc conform redirects with path instead of URL
* Allow testing for path only in redirect check

### Improvements to HtmlContext
* `When I remove attribute ... from ...` to unhide elements
* `Then I see ... before ...` to check sortings.
* TODO: Not found tags are not shown with full content, but only the tag

### Improvements to FormContext
* `When I submit the form with button ...` to distinguish the submit button
* `When I clear field ...` to remove data from a field
* `When I check ... checkbox with value ...` to distinguish between multi-options
* `When I uncheck ... checkbox` to revert checking
* `When I add an input field ...` to add dynamic collection fields 
* `When I remove an input field ...` to remove dynamic collection fields 
* `When I remove a select field ...` to remove dynamic collection fields
* `Then the form contains a select` to check for options in selects
* `Then select ... contains option` to check for options in selects
* `Then select ... does not contain option` to check for options in selects
* TODO: file upload

### Improvements in AbstractDatabaseContext
* `assertObject` returns the found object to allow steps to be built upon the results.
* Support for constructor arguments, including defaults defined in the context.
* `assertCollectionDoesNotContain` helps negation of collection check
* Support creating m:n relations by adding a `$reverseRelationName` parameter.

### Added DateContext
Based on [ClockMock](https://packagist.org/packages/slope-it/clock-mock) and the uopz extension, the context allows you to change the current date inside your tests.

### Added MailerContext in favour of SwiftmailerContext
As Swiftmailer is deprecated in favour of the symfony mailer, we adapted the context as well.

### Added AbstractApiContext
This context will help you build your own API context, like the AbstractDatabaseContext

## v1.4.2

* Fix: Comparing a string to a tag with inner html that contains spaces.

## v1.4.1

* Fix: Error, when a monolog handler is tagged.

## v1.4.0

* Support for PHP 8.2 and Symfony 6.2

## v1.3.0
### Added support for multiselect
`<select multiple>` form fields can now be selected with
```gherkin
And I select "option1,option2" from "hello[multiselect]"
```

### Added check for HTTP headers 
Check the HTTP for headers, including regex compare with `~` at the beginning
```gherkin
Then the response has http headers
  | location | ~/oauth2/authorize |
  | Pragma | no-cache |
```

### Consider HTTP/303 and 308 as valid redirect, too.
This now passes, too if the response code is 303 or 308  
```gherkin
Then I am being redirected to "/test"
```

### Allow regex in some more assertions
```gherkin
Then I am being redirected to "~/test"
Then I see an a tag "~Hello.*"
Then the form contains an input field "~test\[.*_name\]"
Then the command outputs "~Hello"
```

### Negation of command output
```gherkin
Then the command does not output "~Hello"
```

### AbstractDatabaseContext reloaded
The new Abstraction should bring everything you need to create custom contexts based on entities.
You can fully focus upon the business language and let the abstraction do the work for you.
```php
/**
 * @implements AbstractDatabaseContext<Entry>
 */
class MyContext extends AbstractDatabaseContext
{
    #[BeforeScenario]
    public function reset(): void
    {
        // Delete all entries and reset the auto_increment/sequence to 0
        $this->resetDatabase();
        $this->resetSequence();
        // Also reset other (m:n relation) tables
        $this->resetDatabase('another_entity');
    }

    #[Given('there is an entry')]
    public function thereIsAnEntry(TableNode $table): void
    {
        $this->createObject($table);
    }

    #[Given(':id1 is related to :id2')]
    public function isRelatedTo(int $id1, int $id2): void
    {
        $this->createRelation($id1, AnotherEntity::class, $id2, 'relatedTo');
    }

    #[Then('there exists an entry')]
    public function thereExistsAnEntry(TableNode $table): void
    {
        $this->assertObject($table);
    }

    #[Then('there exists no entry')]
    public function thereExistsNoEntry(TableNode $table): void
    {
        $this->assertNoObject($table);
    }
    
    #[Then(':id1 is now related to :id2')]
    public function isNowRelatedTo(int $id1, int $id2): void
    {
        $this->assertCollectionContains($id1, AnotherEntity::class, $id2, 'relatedTo');
    }

    protected function getClassName(): string
    {
        return MyEntity::class;
    }
```
