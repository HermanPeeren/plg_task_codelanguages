<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Store;

\defined('_JEXEC') or die;

/**
 * What the Translator Feedback package keeps about originals and their translations.
 *
 * It sees a new version of an original as a change, and has all translations made again. That is not
 * needed, and costs money, when only the languages of code blocks are set.
 */
interface TranslationQueue
{
	/**
	 * Save an article with its translations staying as good as they were.
	 *
	 * @param  int               $articleId  The article that is saved, an original or not.
	 * @param  callable(): void  $save       Saves it.
	 */
	public function keepTranslations(int $articleId, callable $save): void;

	/**
	 * Whether saving an original would take translations off the site.
	 *
	 * Translations follow their original: when one that is not published is saved, those that are published
	 * are unpublished.
	 */
	public function savingUnpublishes(int $articleId): bool;

	/**
	 * Set the languages in the machine's own version of a translation too.
	 *
	 * A translator's corrections are what differs from it, and this is not one.
	 *
	 * @param  int                 $originalId  The original.
	 * @param  string              $language    The language of the translation.
	 * @param  int                 $blocks      How many blocks the translation has.
	 * @param  array<int, string>  $languages   The language by the number of the block, from 0.
	 */
	public function labelDraft(int $originalId, string $language, int $blocks, array $languages): void;
}
