<?php

/**
 * @package     CodeLanguages
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Yepr\Plugin\Task\CodeLanguages\Html;

\defined('_JEXEC') or die;

/**
 * The text of an article with its code blocks, numbered through the intro and full text together.
 */
final class ArticleText
{
	private const BLOCK = '~(<pre\b[^>]*>)(.*?)(</pre\s*>)~is';

	public function __construct(public readonly string $intro, public readonly string $full)
	{
	}

	/**
	 * @return  list<CodeBlock>
	 */
	public function blocks(): array
	{
		$blocks = [];

		foreach ([$this->intro, $this->full] as $html) {
			preg_match_all(self::BLOCK, $html, $matches, PREG_SET_ORDER);

			foreach ($matches as $match) {
				$blocks[] = new CodeBlock($match[1], $match[2], $match[3]);
			}
		}

		return $blocks;
	}

	/**
	 * The text with languages set on the blocks that have none.
	 *
	 * @param  array<int, string>  $languages  The language by the number of the block, from 0.
	 */
	public function withLanguages(array $languages): self
	{
		$number = -1;
		$label  = static function (array $match) use (&$number, $languages): string {
			$number++;
			$block = new CodeBlock($match[1], $match[2], $match[3]);

			if (!isset($languages[$number]) || $block->language() !== null || $block->hasFormatting()) {
				return $match[0];
			}

			return $block->withLanguage($languages[$number]);
		};

		$intro = preg_replace_callback(self::BLOCK, $label, $this->intro);
		$full  = preg_replace_callback(self::BLOCK, $label, $this->full);

		// Null is a failure of the regular expression engine; an article is never emptied by that.
		return $intro === null || $full === null ? $this : new self($intro, $full);
	}

	public function equals(self $other): bool
	{
		return $this->intro === $other->intro && $this->full === $other->full;
	}
}
