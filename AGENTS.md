Use conventional commits for every commit message. For example, if you add a new feature, your commit message should be: "feat: add new feature". If you fix a bug, your commit message should be: "fix: fix bug". If you make a breaking change, your commit message should be: "BREAKING CHANGE: description of the change".

## Context: you are working with beginner students
The user is a beginner learning OOP and an AI-assisted workflow. Explain what you change and why, in plain language. Prefer small steps over large rewrites. Only change files that the issue is about.

## Security rules (PechPal)
Follow these rules in every file you write or change:
- **Escape all output:** everything after `<?=` goes through `escape_html()` (= `htmlspecialchars()`): user input, values from the database, error messages and links (`<?= escape_html(url("/...")) ?>`). Only exceptions: `Csrf::field()` and fixed HTML written in our own code (like the SVG icons).
- **Validate all input on the server:** never trust `$_POST` or `$_GET`. Read form fields with `post()` and ids from the URL with `get_int()`. Check every value (empty? format? length? allowed values?) in the **setter** of the class and throw an `Exception` with a clear Dutch message. HTML attributes like `required` or `maxlength` are only for convenience, never the only check.
- **Check ownership:** an id from the URL is only a number. Always load objects with a method that also checks the logged-in user (e.g. `Vehicle::findForCustomer($id, $customerId)`).
- **SQL only with prepared statements and named parameters:** never put a variable directly in a query string. Use `:name` placeholders and bind every value with `$stmt->bindValue(":name", $value)`, with `\PDO::PARAM_INT` for ids and `\PDO::PARAM_NULL` when the value is null. Do not use `?` with `execute([...])`. Each name may appear only once per query.
- **Protect every form and every POST:** `Csrf::field()` in the form and `Csrf::check()` at the top of the code that handles it. Protect every page with `Auth::requireRole(...)`.
- **Never show technical errors to the user:** uncaught exceptions go to the friendly error page in `bootstrap.php`. Show only messages from our own setters.
- **No secrets in Git:** passwords and keys stay in `config.php`, which is in `.gitignore`.

## Naming (PechPal)
All names in code and all file names are English. Text the user sees and comments stay Dutch.
- Classes: PascalCase, singular noun (`Mechanic`, `Invoice`). File name = class name (PSR-4).
- Methods: camelCase, start with a verb. `find…()` returns one object or `null`, `all…()` returns an array, `count…()` returns an int, `is…()` / `has…()` / `can…()` return a bool.
- Variables and properties: camelCase, no abbreviations, plural for arrays (`$mechanic`, `$mechanics`, `$formValues`).
- Constants: UPPER_SNAKE_CASE. Helper functions in `functions.php`: snake_case (`escape_html()`, `format_date()`).
- Pages and JS files: kebab-case (`customer/new-call.php`, `assets/js/follow-call.js`). API files: snake_case (`api/call_status.php`).
- Do NOT rename values stored in the database (roles like `klant`, statuses like `aangenomen`) or database columns.

## Issues first
- Never start coding without an issue number. If the student did not give one, ask for it. If no issue exists yet, ask the student to create one with the issue template on GitHub. Do not create issues for them.
- Every commit references the issue: `Refs #N` while working on it, `Fixes #N` when the issue is done.

## Reflection when closing an issue
When the student wants to close an issue (a commit with `Fixes #N`), you must NOT write the reflection yourself. Instead:
1. Ask the student these four questions, one at a time, and wait for each answer:
   - Geleerd: which concept do you understand now that you did not understand before?
   - AI hielp: where did the AI really help you forward?
   - Bijgestuurd: where was the AI wrong, or where did you have to adjust your prompt? How did you notice?
   - Volgende keer: what will you do differently next time?
2. If an answer is vague (e.g. "alles", "niks", "het werkte"), ask one follow-up question to make it concrete.
3. Put the student's own answers in the commit body, word for word (only fix spelling), in this format:

```
feat: add Line class

Fixes #3

Geleerd: ...
AI hielp: ...
Bijgestuurd: ...
Volgende keer: ...
```
