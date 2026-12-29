<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;
use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;
use Yepr\Plugin\Task\CodeLanguages\Run\Corrections;
use Yepr\Plugin\Task\CodeLanguages\Run\Labeller;
use Yepr\Plugin\Task\CodeLanguages\Run\SuggestionList;
use Yepr\Plugin\Task\CodeLanguages\Run\TimeBudget;
use Yepr\Plugin\Task\CodeLanguages\Store\ArticleStore;
use Yepr\Plugin\Task\CodeLanguages\Store\TranslationQueue;

\defined('_JEXEC') or die;

/**
 * Offers the languages of code blocks to the Task Scheduler: parameters in, exit code out.
 */
final class CodeLanguages extends CMSPlugin implements SubscriberInterface
{
	use TaskPluginTrait;

	/**
	 * The name of the list in the log folder.
	 */
	private const LIST = 'code-languages.csv';

	/**
	 * @var  array<string, array<string, string>>
	 */
	protected const TASKS_MAP = [
		'codelanguages.label' => [
			'langConstPrefix' => 'PLG_TASK_CODELANGUAGES_LABEL',
			'form'            => 'label',
			'method'          => 'label',
		],
	];

	/**
	 * @var  boolean
	 */
	protected $autoloadLanguage = true;

	/**
	 * @param  array<string, mixed>  $config     The plugin's configuration.
	 * @param  string                $logFolder  Where the list goes.
	 */
	public function __construct(
		array $config,
		private readonly ArticleStore $articles,
		private readonly TranslationQueue $queue,
		private readonly LanguageDetector $detector,
		private readonly UserFactoryInterface $users,
		private readonly string $logFolder
	) {
		parent::__construct($config);
	}

	/**
	 * @return  array<string, string>
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onTaskOptionsList'    => 'advertiseRoutines',
			'onExecuteTask'        => 'standardRoutineHandler',
			'onContentPrepareForm' => 'enhanceTaskItemForm',
		];
	}

	/**
	 * @return  int  The task's exit code.
	 */
	protected function label(ExecuteTaskEvent $event): int
	{
		$params      = $event->getArgument('params');
		$corrections = Corrections::fromText((string) ($params->corrections ?? ''));
		$userId      = (int) ($params->as_user ?? 0);

		// A correction that is not understood must not end in the wrong language being saved.
		if ($corrections->unread !== []) {
			$this->logTask('Stopped: these corrections cannot be read: ' . implode(' | ', $corrections->unread), 'error');

			return Status::KNOCKOUT;
		}

		$labeller = new Labeller(
			$this->articles,
			$this->queue,
			$this->detector,
			fn (string $message, string $priority) => $this->logTask($message, $priority)
		);

		try {
			if ((int) ($params->dry_run ?? 1) !== 0) {
				$labeller->suggest($corrections, new SuggestionList(rtrim($this->logFolder, '/\\') . '/' . self::LIST));

				return Status::OK;
			}

			$budget = new TimeBudget(max(1, (int) ($params->time_budget ?? 20)));
			$done   = $labeller->label($corrections, $budget, $userId > 0 ? $this->users->loadUserById($userId) : null);
		} catch (\RuntimeException $e) {
			// What was saved before this is kept; running the task again goes on from there.
			$this->logTask('Stopped: ' . $e->getMessage(), 'error');

			return Status::KNOCKOUT;
		}

		return $done ? Status::OK : Status::WILL_RESUME;
	}
}
