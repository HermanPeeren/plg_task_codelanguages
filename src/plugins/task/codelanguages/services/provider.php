<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\Task\CodeLanguages\Extension\CodeLanguages;
use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;
use Yepr\Plugin\Task\CodeLanguages\Store\ArticleStore;
use Yepr\Plugin\Task\CodeLanguages\Store\DatabaseArticleStore;
use Yepr\Plugin\Task\CodeLanguages\Store\DatabaseTranslationQueue;
use Yepr\Plugin\Task\CodeLanguages\Store\NoTranslationQueue;
use Yepr\Plugin\Task\CodeLanguages\Store\TranslationQueue;

/**
 * The composition root: the only place the plugin's services are put together.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->share(LanguageDetector::class, static fn (): LanguageDetector => new LanguageDetector());

		$container->share(ArticleStore::class, static fn (Container $container): ArticleStore => new DatabaseArticleStore(
			$container->get(DatabaseInterface::class),
			static fn () => Factory::getApplication()->bootComponent('com_content'),
			// Translator Feedback knows which language is translated; without it, that is the site's own.
			(string) (ComponentHelper::getParams('com_translations')->get('source_language')
				?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB'))
		));

		$container->share(TranslationQueue::class, static fn (Container $container): TranslationQueue =>
			ComponentHelper::isInstalled('com_translations')
			? new DatabaseTranslationQueue($container->get(DatabaseInterface::class))
			: new NoTranslationQueue());

		$container->set(
			PluginInterface::class,
			$container->lazy(CodeLanguages::class, static function (Container $container): CodeLanguages {
				$application = Factory::getApplication();
				$plugin      = new CodeLanguages(
					(array) PluginHelper::getPlugin('task', 'codelanguages'),
					$container->get(ArticleStore::class),
					$container->get(TranslationQueue::class),
					$container->get(LanguageDetector::class),
					$container->get(UserFactoryInterface::class),
					(string) $application->get('log_path')
				);
				$plugin->setApplication($application);

				return $plugin;
			})
		);
	}
};
