# Security review

Last full review: 0.1.1, 2026-12-29.

## What is input here

- **The task form**, filled in by a backend user who may manage scheduled tasks.
  - `corrections` is only used where it matches `<id>.<number> = <language>`, with a language of
    letters, digits, `+` and `-`; anything else stops the task. So it cannot bring markup into an article.
  - the other fields are cast to integers.
- **The articles.** Their text is not trusted to be well-formed: it is changed inside `<pre>` elements
  only, and stays as it was when a regular expression fails.

There are no frontend entry points, no uploads, no requests to other sites, no use of superglobals.
Updates are fetched by Joomla itself, over https from GitHub.

## Points checked

| Point | How |
|---|---|
| SQL injection | all values are bound; names go through `quoteName()` |
| XSS | no output; a class name is added from a fixed list or a checked correction |
| Files | one CSV file with a fixed name, in the site's own log folder |
| CSV formulas | cells with text from articles that start with `=`, `+`, `-` or `@` get a quote |
| Updates | `updates.xml` has the SHA-512 of each package, which Joomla checks after downloading |
| Access | the Task Scheduler's own permissions |
| Denial of service | a time budget per run; one group of articles in memory at a time |

## Release checklist

- [ ] `composer test`, `composer analyse`, `composer cs`, `composer audit`
- [ ] This page read again against the changes; date and version updated
- [ ] A dry run and a real run on a copy of a site with Translator Feedback
