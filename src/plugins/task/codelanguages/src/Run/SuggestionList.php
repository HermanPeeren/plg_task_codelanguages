<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Run;

\defined('_JEXEC') or die;

/**
 * The list a person checks before anything is changed, as a CSV file for a spreadsheet.
 */
final class SuggestionList
{
	private const LENGTH = 200;

	/**
	 * @var  list<list<string>>
	 */
	private array $rows = [];

	/**
	 * @param  string  $path  Where the file goes.
	 */
	public function __construct(public readonly string $path)
	{
	}

	/**
	 * @param  string       $block         The block's number, e.g. '13.2'.
	 * @param  string|null  $language      The language it gets, null when it is left as it is.
	 * @param  int          $translations  How many translations get it too.
	 */
	public function add(
		string $block,
		string $articleLanguage,
		string $title,
		?string $language,
		string $reason,
		int $translations,
		string $code
	): void {
		$code = trim((string) preg_replace('~\s+~u', ' ', $code));

		$this->rows[] = [
			$block,
			$language ?? Corrections::SKIP,
			$reason,
			(string) $translations,
			$articleLanguage,
			self::cell($title),
			self::cell(mb_substr($code, 0, self::LENGTH)),
		];
	}

	/**
	 * @throws  \RuntimeException  When the file cannot be written.
	 */
	public function write(): void
	{
		$file = @fopen($this->path, 'wb');

		if ($file === false) {
			throw new \RuntimeException('cannot write ' . $this->path);
		}

		// The byte order mark tells a spreadsheet that this is UTF-8.
		fwrite($file, "\xEF\xBB\xBF");

		foreach ([['block', 'language', 'reason', 'translations', 'article language', 'article', 'code'], ...$this->rows] as $row) {
			fputcsv($file, $row, ';', '"', '');
		}

		fclose($file);
	}

	/**
	 * Text that a spreadsheet will not take for a formula.
	 */
	private static function cell(string $text): string
	{
		return preg_match('~^[=+@\t-]~', $text) === 1 ? "'" . $text : $text;
	}
}
