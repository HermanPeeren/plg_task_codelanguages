<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Run;

use Joomla\CMS\User\User;
use Yepr\Plugin\Task\CodeLanguages\Html\CodeBlock;
use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;
use Yepr\Plugin\Task\CodeLanguages\Html\Suggestion;
use Yepr\Plugin\Task\CodeLanguages\Store\Article;
use Yepr\Plugin\Task\CodeLanguages\Store\ArticleStore;
use Yepr\Plugin\Task\CodeLanguages\Store\TranslationQueue;

\defined('_JEXEC') or die;

/**
 * Gives the code blocks of all articles their language.
 *
 * The language is found in the original only. Its translations have the same blocks in the same order,
 * and get the same languages, also where a comment in the code was translated.
 *
 * What is done is seen from the articles themselves, so a run that is out of time needs to leave nothing
 * behind: the next one goes on with the articles that still have blocks without a language.
 */
final class Labeller
{
	/**
	 * @param  \Closure(string, string): void  $log  Takes a line for the task log and its priority.
	 */
	public function __construct(
		private readonly ArticleStore $articles,
		private readonly TranslationQueue $queue,
		private readonly LanguageDetector $detector,
		private readonly \Closure $log
	) {
	}

	/**
	 * List what label() would do, without changing anything.
	 */
	public function suggest(Corrections $corrections, SuggestionList $list): void
	{
		$blocks   = 0;
		$left     = 0;
		$articles = 0;

		foreach ($this->articles->groups() as $ids) {
			$original = $this->articles->find($ids[0]);

			if ($original === null) {
				continue;
			}

			$suggestions  = $this->suggestions($original, $corrections);
			$languages    = self::languages($suggestions);
			$translations = [];

			foreach ($ids as $id) {
				$article = $id === $original->id ? $original : $this->articles->find($id);

				if ($article === null) {
					continue;
				}

				if (!$this->matches($article, $original)) {
					continue;
				}

				$articles += $article->text->withLanguages($languages)->equals($article->text) ? 0 : 1;

				if ($article !== $original) {
					$translations[] = $article->text->blocks();
				}
			}

			foreach ($original->text->blocks() as $number => $block) {
				if ($block->language() !== null) {
					continue;
				}

				$suggestion = $suggestions[$number];
				$same       = \count(array_filter(
					$translations,
					static fn (array $others): bool => $others[$number]->language() === null && !$others[$number]->hasFormatting()
				));

				$list->add(
					$original->id . '.' . ($number + 1),
					$original->language,
					$original->title,
					$suggestion->language,
					$suggestion->reason,
					$suggestion->language === null ? 0 : $same,
					$block->text()
				);

				$blocks += $suggestion->language === null ? 0 : 1;
				$left   += $suggestion->language === null ? 1 : 0;
			}
		}

		$list->write();

		$this->log(\sprintf(
			'Dry run done: %d code block(s) would get a language and %d would stay as they are; with the translations, %d article(s) would be saved.'
				. ' Nothing is changed yet. The list is in %s.',
			$blocks,
			$left,
			$articles,
			$list->path
		));
	}

	/**
	 * Save the articles with the languages set, as far as the time allows.
	 *
	 * @return  bool  Whether all is done; false when the next run has to go on.
	 */
	public function label(Corrections $corrections, TimeBudget $budget, ?User $user): bool
	{
		$saved   = 0;
		$skipped = 0;

		foreach ($this->articles->groups() as $ids) {
			$original = $this->articles->find($ids[0]);

			if ($original === null) {
				continue;
			}

			$languages = self::languages($this->suggestions($original, $corrections));

			foreach ($ids as $id) {
				$article = $id === $original->id ? $original : $this->articles->find($id);

				if ($article === null || !$this->matches($article, $original)) {
					$skipped++;

					continue;
				}

				$text = $article->text->withLanguages($languages);

				if ($text->equals($article->text)) {
					continue;
				}

				// At least one article a run, or a slow site would never get further.
				if ($saved > 0 && $budget->isSpent()) {
					$this->log(\sprintf('Saved %d article(s) in this run; time is up, the next run goes on.', $saved));

					return false;
				}

				$name = self::name($article);

				if ($article->isCheckedOut) {
					$skipped++;
					$this->log($name . ' is open in an editor and was skipped; run the task again when it is closed.', 'warning');

					continue;
				}

				if ($this->queue->savingUnpublishes($article->id)) {
					$skipped++;
					$this->log(
						$name . ' is not published but has published translations, which saving it would unpublish, so it was skipped.',
						'warning'
					);

					continue;
				}

				try {
					$this->queue->keepTranslations(
						$article->id,
						fn () => $this->articles->save($article, $text, 'Languages of code blocks set', $user)
					);

					if ($article !== $original) {
						$this->queue->labelDraft($original->id, $article->language, \count($article->text->blocks()), $languages);
					}

					$saved++;
				} catch (\Exception $e) {
					$skipped++;
					$this->log(\sprintf('%s could not be saved: %s', $name, $e->getMessage()), 'warning');
				}
			}
		}

		$this->log(\sprintf('All done: %d article(s) saved in this run, %d skipped.', $saved, $skipped));

		return true;
	}

	/**
	 * @return  Suggestion[]  By the number of the block, from 0.
	 */
	private function suggestions(Article $original, Corrections $corrections): array
	{
		$suggestions = [];

		foreach ($original->text->blocks() as $number => $block) {
			$suggestions[] = $this->suggestion($block, $corrections->for($original->id, $number + 1));
		}

		return $suggestions;
	}

	private function suggestion(CodeBlock $block, ?string $correction): Suggestion
	{
		$language = $block->language();

		if ($language !== null) {
			return new Suggestion(LanguageDetector::canonical($language), 'already set');
		}

		if ($correction === Corrections::SKIP) {
			return new Suggestion(null, 'your correction');
		}

		if ($block->hasFormatting()) {
			return new Suggestion(null, 'has a link or other formatting, which highlighting would remove');
		}

		if ($correction !== null) {
			return new Suggestion($correction, 'your correction');
		}

		if (preg_match('~[^\s\x{00A0}]~u', $block->text()) !== 1) {
			return new Suggestion(null, 'is empty');
		}

		$hint = $block->hint();

		return $hint !== null ? new Suggestion($hint, 'given by another highlighter') : $this->detector->detect($block->text());
	}

	/**
	 * @param   Suggestion[]  $suggestions
	 *
	 * @return  array<int, string>
	 */
	private static function languages(array $suggestions): array
	{
		return array_filter(array_map(static fn (Suggestion $suggestion): ?string => $suggestion->language, $suggestions));
	}

	/**
	 * Whether an article has the blocks of its original, so that these can be told apart by their number.
	 */
	private function matches(Article $article, Article $original): bool
	{
		$own      = \count($article->text->blocks());
		$expected = \count($original->text->blocks());

		if ($own !== $expected) {
			$this->log(
				\sprintf(
					'%s has %d code block(s) and its original %d has %d, so it is left as it is.',
					self::name($article),
					$own,
					$original->id,
					$expected
				),
				'warning'
			);
		}

		return $own === $expected;
	}

	private static function name(Article $article): string
	{
		return \sprintf('Article %d (%s) "%s"', $article->id, $article->language, $article->title);
	}

	private function log(string $message, string $priority = 'info'): void
	{
		($this->log)($message, $priority);
	}
}
