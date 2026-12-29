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
 * The language a code block seems to be in, and what gave it away.
 */
final class Suggestion
{
	/**
	 * What Prism and TinyMCE call text that is not code.
	 */
	public const PLAIN = 'none';

	/**
	 * @param  string|null  $language  The Prism name of the language; null when the block is better left alone.
	 * @param  string       $reason    Why, for the person who checks the list.
	 */
	public function __construct(public readonly ?string $language, public readonly string $reason)
	{
	}
}
