<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Store;

use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;

\defined('_JEXEC') or die;

/**
 * An article with code blocks, as it is in the database now.
 */
final class Article
{
	public function __construct(
		public readonly int $id,
		public readonly int $categoryId,
		public readonly string $language,
		public readonly string $title,
		public readonly bool $isCheckedOut,
		public readonly ArticleText $text
	) {
	}
}
