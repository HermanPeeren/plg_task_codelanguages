<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Store;

use Joomla\CMS\User\User;
use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;

\defined('_JEXEC') or die;

/**
 * Where the articles are.
 */
interface ArticleStore
{
	/**
	 * The articles with <pre> elements, an original together with its translations.
	 *
	 * @return  list<non-empty-list<int>>  Article ids; the first of each group is the original. An article
	 *                                     without an original among them is a group of its own.
	 */
	public function groups(): array;

	/**
	 * @return  Article|null  Null when it is gone.
	 */
	public function find(int $id): ?Article;

	/**
	 * Save an article with a new text, and a new version of it in the history.
	 *
	 * @throws  \RuntimeException  When it is not saved.
	 */
	public function save(Article $article, ArticleText $text, string $note, ?User $user): void;
}
