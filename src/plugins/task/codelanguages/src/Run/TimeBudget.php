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
 * How long a run may go on: a run from the browser has to end before the server ends it.
 */
final class TimeBudget
{
	private readonly \Closure $clock;

	private readonly float $end;

	/**
	 * @param  int                       $seconds  The seconds this run may take.
	 * @param  (\Closure(): float)|null  $clock    Gives the time in seconds.
	 */
	public function __construct(int $seconds, ?\Closure $clock = null)
	{
		$this->clock = $clock ?? static fn (): float => microtime(true);
		$this->end   = ($this->clock)() + $seconds;
	}

	public function isSpent(): bool
	{
		return ($this->clock)() >= $this->end;
	}
}
