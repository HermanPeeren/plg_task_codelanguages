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
 * For a site without Translator Feedback: there is nothing to keep.
 */
final class NoTranslationQueue implements TranslationQueue
{
	public function keepTranslations(int $articleId, callable $save): void
	{
		$save();
	}

	public function savingUnpublishes(int $articleId): bool
	{
		return false;
	}

	public function labelDraft(int $originalId, string $language, int $blocks, array $languages): void
	{
	}
}
