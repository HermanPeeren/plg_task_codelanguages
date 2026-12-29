<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Run;

use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;

\defined('_JEXEC') or die;

/**
 * The languages a person gave, where the suggestion in the list was not right.
 *
 * One per line, as "13.2 = sql": the block as it is numbered in the list, and the language or "skip".
 */
final class Corrections
{
	public const SKIP = 'skip';

	/**
	 * @param  array<string, string>  $languages  The language by block, e.g. '13.2'.
	 * @param  string[]               $unread     The lines that could not be read.
	 */
	private function __construct(private readonly array $languages, public readonly array $unread)
	{
	}

	public static function fromText(string $text): self
	{
		$languages = [];
		$unread    = [];

		foreach (preg_split('~\R~', $text) ?: [] as $line) {
			$line = trim($line);

			if ($line === '') {
				continue;
			}

			if (preg_match('~^(\d+)\.(\d+)\s*[=:]\s*([a-z][a-z\d+-]*)$~i', $line, $match) !== 1) {
				$unread[] = $line;

				continue;
			}

			$languages[(int) $match[1] . '.' . (int) $match[2]] = LanguageDetector::canonical($match[3]);
		}

		return new self($languages, $unread);
	}

	/**
	 * @param  int  $article  The article's id.
	 * @param  int  $number   The number of the block in the list, from 1.
	 */
	public function for(int $article, int $number): ?string
	{
		return $this->languages[$article . '.' . $number] ?? null;
	}
}
