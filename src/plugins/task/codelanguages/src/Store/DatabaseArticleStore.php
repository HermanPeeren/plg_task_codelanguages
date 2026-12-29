<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Store;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;

\defined('_JEXEC') or die;

/**
 * The articles of com_content.
 *
 * They are saved through its own model: Joomla then makes the version in #__history along with it, and
 * Smart Search and other extensions take part as for a save in the editor.
 */
final class DatabaseArticleStore implements ArticleStore
{
	/**
	 * @param  \Closure(): ComponentInterface  $content         Boots com_content, when an article is saved.
	 * @param  string                          $sourceLanguage  The language articles are translated from.
	 */
	public function __construct(
		private readonly DatabaseInterface $db,
		private readonly \Closure $content,
		private readonly string $sourceLanguage
	) {
	}

	public function groups(): array
	{
		$context = 'com_content.item';
		$trashed = -2;
		$like    = '%<pre%';
		$query   = $this->db->createQuery()
			->select($this->db->quoteName(['article.id', 'article.language', 'association.key'], ['id', 'language', 'key']))
			->from($this->db->quoteName('#__content', 'article'))
			->join(
				'LEFT',
				$this->db->quoteName('#__associations', 'association'),
				$this->db->quoteName('association.id') . ' = ' . $this->db->quoteName('article.id')
					. ' AND ' . $this->db->quoteName('association.context') . ' = :context'
			)
			->where($this->db->quoteName('article.state') . ' <> :trashed')
			->where('(' . $this->db->quoteName('article.introtext') . ' LIKE :intro OR ' . $this->db->quoteName('article.fulltext') . ' LIKE :full)')
			->order($this->db->quoteName('article.id'))
			->bind(':context', $context)
			->bind(':trashed', $trashed, ParameterType::INTEGER)
			->bind(':intro', $like)
			->bind(':full', $like);

		$originals    = [];
		$translations = [];
		$groups       = [];

		foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
			$key = (string) $row->key;

			if ($key === '') {
				$groups[] = [(int) $row->id];
			} elseif ($row->language === $this->sourceLanguage) {
				$originals[$key] = (int) $row->id;
			} else {
				$translations[$key][] = (int) $row->id;
			}
		}

		foreach ($originals as $key => $id) {
			$groups[] = [$id, ...($translations[$key] ?? [])];
			unset($translations[$key]);
		}

		foreach ($translations as $ids) {
			foreach ($ids as $id) {
				$groups[] = [$id];
			}
		}

		usort($groups, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

		return $groups;
	}

	public function find(int $id): ?Article
	{
		$query = $this->db->createQuery()
			->select($this->db->quoteName(['catid', 'language', 'title', 'checked_out', 'introtext', 'fulltext']))
			->from($this->db->quoteName('#__content'))
			->where($this->db->quoteName('id') . ' = :id')
			->bind(':id', $id, ParameterType::INTEGER);
		$row   = $this->db->setQuery($query)->loadObject();

		if ($row === null) {
			return null;
		}

		return new Article(
			$id,
			(int) $row->catid,
			(string) $row->language,
			(string) $row->title,
			(int) $row->checked_out !== 0,
			new ArticleText((string) $row->introtext, (string) $row->fulltext)
		);
	}

	public function save(Article $article, ArticleText $text, string $note, ?User $user): void
	{
		$component = ($this->content)();

		if (!$component instanceof MVCFactoryServiceInterface) {
			throw new \RuntimeException('com_content is not there');
		}

		// A model remembers the item it saved, so every article gets its own.
		$model = $component->getMVCFactory()->createModel('Article', 'Administrator', ['ignore_request' => true]);

		if (!$model instanceof AdminModel) {
			throw new \RuntimeException('com_content has no article model');
		}

		if ($user !== null) {
			$model->setCurrentUser($user);
		}

		$saved = $model->save([
			'id'           => $article->id,
			'catid'        => $article->categoryId,
			'introtext'    => $text->intro,
			'fulltext'     => $text->full,
			'version_note' => $note,
		]);

		if (!$saved) {
			throw new \RuntimeException('the article model refused to save');
		}
	}
}
