# Developing the Code Languages plugin

## Layout

`src/` is the root of the installable package, laid out as it will be on a site:

```
src/
  codelanguages.xml                    the manifest
  script.php                           checks Joomla 6.1 / PHP 8.3, enables the plugin
  plugins/task/codelanguages/
    services/provider.php              the only place that wires services
    forms/label.xml                    the task's parameters
    language/en-GB/
    src/
      Extension/CodeLanguages.php      the task plugin: parameters in, exit code out
      Html/ArticleText.php             finds and numbers the <pre> elements of an article
      Html/CodeBlock.php               one <pre>: its language, text, and itself with a language
      Html/LanguageDetector.php        recognizes the language of a piece of code
      Run/Labeller.php                 one run: list the suggestions, or save the articles
      Run/Corrections.php              the languages given by hand
      Run/SuggestionList.php           the CSV file
      Run/TimeBudget.php
      Store/ArticleStore.php           interface; DatabaseArticleStore on com_content's model
      Store/TranslationQueue.php       interface; DatabaseTranslationQueue for Translator Feedback
tests/Unit                             PHPUnit, no Joomla, no database
tests/cypress                          specs against the development site
```

## Translator Feedback

That package compares versions of an original in `#__history`. A new version with another text sends
all translations back to `pending`, to be translated again. `DatabaseTranslationQueue` therefore:

- remembers the state of the translations before an original is saved, puts it back afterwards, and
  records the new version as the one they were made from, if they were made from the last one;
- sets the languages in `machine_draft` too, because the difference between that and the translation
  is what a translator corrected.

It reads and writes `#__translations_queue_states`, so look at it again when that table changes.

## The development site

`/joomla` is git-ignored and served at `http://localhost/plg_task_codelanguages/joomla`. Copy
`cypress.env.json.dist` to `cypress.env.json` for the login.

## Commands

`composer test`, `composer analyse`, `composer cs`, `composer cs-fix`, `composer audit`,
`composer build`, `composer install-local`, `npx cypress run`.

## Known limits

- Only articles (`#__content`), no categories, modules or custom fields.
- The language is recognized by marks, not by parsing: short snippets can be taken for plain text.
- Numbers in the list hold as long as nobody adds or removes a block in that article.
