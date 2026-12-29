<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Store;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;

\defined('_JEXEC') or die;

/**
 * The queue in the tables of Translator Feedback.
 */
final class DatabaseTranslationQueue implements TranslationQueue
{
	private const CONTENT_TYPE = 'com_content.article';

	/**
	 * The states of a translation that is there; it belongs to the version of the original it was made from.
	 */
	private const TRANSLATED = ['review', 'approved', 'published'];

	public function __construct(private readonly DatabaseInterface $db)
	{
	}

	public function keepTranslations(int $articleId, callable $save): void
	{
		$translations = $this->translations($articleId);
		$before       = $translations === [] ? 0 : $this->latestVersion($articleId);

		try {
			$save();
		} finally {
			$after = $translations === [] ? 0 : $this->latestVersion($articleId);

			// Without a new version nothing was taken for a change.
			if ($after !== $before) {
				foreach ($translations as $translation) {
					$this->restore($translation, $before, $after);
				}
			}
		}
	}

	public function savingUnpublishes(int $articleId): bool
	{
		$type      = self::CONTENT_TYPE;
		$context   = 'com_content.item';
		$published = 1;
		$name      = $this->db->quoteName(...);
		$query     = $this->db->createQuery()
			->select('COUNT(*)')
			->from($this->db->quoteName('#__content', 'original'))
			->join('INNER', $this->db->quoteName('#__translations_queue', 'queue'), $name('queue.content_id') . ' = ' . $name('original.id'))
			->join('INNER', $this->db->quoteName('#__translations_queue_states', 'state'), $name('state.queue_id') . ' = ' . $name('queue.id'))
			->join('INNER', $this->db->quoteName('#__associations', 'own'), $name('own.id') . ' = ' . $name('original.id'))
			->join(
				'INNER',
				$this->db->quoteName('#__associations', 'other'),
				$name('other.key') . ' = ' . $name('own.key') . ' AND ' . $name('other.context') . ' = ' . $name('own.context')
			)
			->join(
				'INNER',
				$this->db->quoteName('#__content', 'translation'),
				$name('translation.id') . ' = ' . $name('other.id') . ' AND ' . $name('translation.language') . ' = ' . $name('state.target_language')
			)
			->where($name('original.id') . ' = :article')
			->where($name('original.state') . ' <> :notPublished')
			->where($name('translation.state') . ' = :published')
			->where($name('queue.content_type') . ' = :type')
			->where($name('own.context') . ' = :context')
			->bind(':article', $articleId, ParameterType::INTEGER)
			->bind(':notPublished', $published, ParameterType::INTEGER)
			->bind(':published', $published, ParameterType::INTEGER)
			->bind(':type', $type)
			->bind(':context', $context);

		return (int) $this->db->setQuery($query)->loadResult() > 0;
	}

	public function labelDraft(int $originalId, string $language, int $blocks, array $languages): void
	{
		foreach ($this->translations($originalId, $language) as $translation) {
			$draft = json_decode((string) $translation->machine_draft, true);

			if (!\is_array($draft)) {
				continue;
			}

			$text = new ArticleText((string) ($draft['introtext'] ?? ''), (string) ($draft['fulltext'] ?? ''));

			// A translator who added or removed a block changed the numbers.
			if (\count($text->blocks()) !== $blocks) {
				continue;
			}

			$labelled = $text->withLanguages($languages);

			if ($labelled->equals($text)) {
				continue;
			}

			foreach (['introtext' => $labelled->intro, 'fulltext' => $labelled->full] as $field => $html) {
				if (isset($draft[$field])) {
					$draft[$field] = $html;
				}
			}

			$id    = (int) $translation->id;
			$json  = json_encode($draft, JSON_THROW_ON_ERROR);
			$query = $this->db->createQuery()
				->update($this->db->quoteName('#__translations_queue_states'))
				->set($this->db->quoteName('machine_draft') . ' = :draft')
				->where($this->db->quoteName('id') . ' = :id')
				->bind(':draft', $json)
				->bind(':id', $id, ParameterType::INTEGER);

			$this->db->setQuery($query)->execute();
		}
	}

	/**
	 * @return  \stdClass[]  The rows of an original's translations; none when the article is not an original.
	 */
	private function translations(int $articleId, ?string $language = null): array
	{
		$type  = self::CONTENT_TYPE;
		$query = $this->db->createQuery()
			->select($this->db->quoteName(
				['state.id', 'state.translation_state', 'state.attempts', 'state.last_error', 'state.source_version_id'],
				['id', 'translation_state', 'attempts', 'last_error', 'source_version_id']
			))
			->from($this->db->quoteName('#__translations_queue_states', 'state'))
			->join(
				'INNER',
				$this->db->quoteName('#__translations_queue', 'queue'),
				$this->db->quoteName('queue.id') . ' = ' . $this->db->quoteName('state.queue_id')
			)
			->where($this->db->quoteName('queue.content_type') . ' = :type')
			->where($this->db->quoteName('queue.content_id') . ' = :article')
			->bind(':type', $type)
			->bind(':article', $articleId, ParameterType::INTEGER);

		if ($language !== null) {
			$query->select($this->db->quoteName('state.machine_draft', 'machine_draft'))
				->where($this->db->quoteName('state.target_language') . ' = :language')
				->bind(':language', $language);
		}

		return $this->db->setQuery($query)->loadObjectList() ?: [];
	}

	private function latestVersion(int $articleId): int
	{
		$item  = self::CONTENT_TYPE . '.' . $articleId;
		$query = $this->db->createQuery()
			->select('MAX(' . $this->db->quoteName('version_id') . ')')
			->from($this->db->quoteName('#__history'))
			->where($this->db->quoteName('item_id') . ' = :item')
			->bind(':item', $item);

		return (int) $this->db->setQuery($query)->loadResult();
	}

	/**
	 * Put a translation back in the state it had, made from the new version if it was made from the last one.
	 */
	private function restore(\stdClass $translation, int $before, int $after): void
	{
		$id       = (int) $translation->id;
		$state    = (string) $translation->translation_state;
		$attempts = (int) $translation->attempts;
		$error    = (string) $translation->last_error;
		$version  = (int) $translation->source_version_id;

		if ($version === $before && $version > 0 && \in_array($state, self::TRANSLATED, true)) {
			$version = $after;
		}

		$query = $this->db->createQuery()
			->update($this->db->quoteName('#__translations_queue_states'))
			->set($this->db->quoteName('translation_state') . ' = :state')
			->set($this->db->quoteName('attempts') . ' = :attempts')
			->set($this->db->quoteName('last_error') . ' = :error')
			->set($this->db->quoteName('source_version_id') . ' = :version')
			->where($this->db->quoteName('id') . ' = :id')
			->bind(':state', $state)
			->bind(':attempts', $attempts, ParameterType::INTEGER)
			->bind(':error', $error)
			->bind(':version', $version, ParameterType::INTEGER)
			->bind(':id', $id, ParameterType::INTEGER);

		$this->db->setQuery($query)->execute();
	}
}
