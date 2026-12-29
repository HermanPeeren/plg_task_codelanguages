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
 * Recognizes the language of a short piece of code.
 *
 * No statistics, only marks a person would go by too, tried from the most to the least telling.
 * What has none of them is called plain text: that shows it as it is, where a wrong language
 * would colour it at random.
 */
final class LanguageDetector
{
	/**
	 * Names people and other highlighters use, by the name Prism and the TinyMCE dialog use.
	 */
	private const ALIASES = [
		'apache'   => 'apacheconf',
		'htaccess' => 'apacheconf',
		'html'     => 'markup',
		'xml'      => 'markup',
		'svg'      => 'markup',
		'js'       => 'javascript',
		'plain'    => Suggestion::PLAIN,
		'text'     => Suggestion::PLAIN,
		'txt'      => Suggestion::PLAIN,
		'ps1'      => 'powershell',
		'sh'       => 'bash',
		'shell'    => 'bash',
		'yml'      => 'yaml',
	];

	/**
	 * Programs a command line in documentation starts with.
	 */
	private const COMMANDS = 'a2enmod|alias|apt|apt-get|brew|cat|cd|chmod|chown|composer|cp|curl|dd|ddev|docker|docker-compose|emerge'
		. '|export|find|git|grep|gunzip|gzip|ln|ls|mariadb|mkcert|mkdir|mv|mysql|mysqldump|mysql_secure_installation|nano|nmap|node|npm|npx'
		. '|php|phpunit|raspi-config|rm|route|rsync|scp|service|ssh|sudo|systemctl|tar|touch|unzip|vendor/bin/\S+|wget|zip';

	/**
	 * The patterns, in the order they are tried: language, pattern, reason.
	 */
	private const PATTERNS = [
		['bash', '~\A#!\s*/\S*sh\b~', 'starts with #!/bin/bash or the like'],
		['php', '~<\?(php|=)~', 'has a PHP opening tag'],
		[
			'nginx',
			'~^\s*((server|http|events|upstream\s+\S+|location\s[^{\n]+)\s*\{\s*$'
				. '|(worker_processes|gzip\w*|fastcgi_\w+|try_files|listen)\s[^\n]*;\s*$)~m',
			'has an nginx directive',
		],
		[
			'apacheconf',
			'~^\s*(Rewrite(Engine|Cond|Rule|Base)\s|Auth(Type|Name|UserFile)\s|Require\s|Options\s+[-+]|AccessFileName\s|IndexIgnore\s'
				. '|<(IfModule|Files|FilesMatch|Directory|VirtualHost)\b)~m',
			'has an Apache directive',
		],
		['powershell', '~^\s*([A-Z][a-z]+-[A-Z]\w+(\s+-\w|\s*\|)|wsl(\.exe)?\s|\$env:\w)~m', 'has a PowerShell or Windows command'],
		[
			'sql',
			'~\A\s*(--[^\n]*\n\s*)*(SELECT|INSERT\s+INTO|UPDATE|DELETE\s+FROM|CREATE|ALTER|DROP|GRANT|EXIT;)(\s|\z)~',
			'starts with an SQL statement',
		],
		['javascript', '~\A\s*\{\s*[a-z]\w*\s*:|^\s*(const|let)\s+\w+\s*=|=>\s*\{|document\.\w+\(~m', 'has JavaScript syntax'],
		['json', '~\A\s*[\[{]?\s*(//[^\n]*\n\s*)*"[^"\n]+"\s*:~', 'starts with a "key": in quotes'],
		[
			'php',
			'~(^|[\s(!])\$\w+\s*(->|=[^=]|\[)|\$this\b|^\s*use\s+\w+(\\\\\w+)+|^\s*(abstract |final )*class\s+\w+[^{};\n]*\{'
				. '|^\s*(echo|return)\s[^\n]*;\s*$|\b[A-Z]\w+::\w+\(~m',
			'has PHP syntax',
		],
		[
			'markup',
			'~^\s*(</?[a-z][\w:-]*(\s[^<>]*)?/?>|<!--|<!DOCTYPE|<\?xml|<[a-z][\w:-]*\s*$|<[a-z][\w:-]*\s+[\w:-]+=)'
				. '|\A\s*data-[\w-]+="~mi',
			'has HTML or XML tags',
		],
		['css', '~^[^{};\n]*[^{};\s][^{};\n]*\{\s*(--)?[a-z-]+\s*:[^;{}]+;~m', 'has CSS rules'],
	];

	/**
	 * The name Prism uses for a language.
	 */
	public static function canonical(string $language): string
	{
		$language = strtolower(trim($language));

		return self::ALIASES[$language] ?? $language;
	}

	/**
	 * Tell what a piece of code is.
	 *
	 * @param  string  $code  The code as the reader sees it, without markup.
	 */
	public function detect(string $code): Suggestion
	{
		$code = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $code);

		foreach (self::PATTERNS as [$language, $pattern, $reason]) {
			if (preg_match($pattern, $code) === 1) {
				return new Suggestion($language, $reason);
			}
		}

		$lines = array_values(array_filter(array_map('rtrim', explode("\n", $code)), static fn (string $line): bool => trim($line) !== ''));

		if (self::isCommandLine($lines)) {
			return new Suggestion('bash', 'starts with a command');
		}

		if (self::isYaml($lines)) {
			return new Suggestion('yaml', 'has only keys and list items');
		}

		if (self::isIni($lines)) {
			return new Suggestion('ini', 'has only key = value lines');
		}

		return new Suggestion(Suggestion::PLAIN, 'no code recognized');
	}

	/**
	 * Whether the first line that is not a comment runs a program.
	 *
	 * @param  string[]  $lines
	 */
	private static function isCommandLine(array $lines): bool
	{
		foreach ($lines as $line) {
			$line = trim($line);

			// A root prompt looks like a comment, but has a command after it.
			if (preg_match('~^([#$]\s+)?((' . self::COMMANDS . ')(\s|$)|/\S*/(php|ea-php|bash|sh)[\d.]*\s+\S)~', $line) === 1) {
				return true;
			}

			if (!str_starts_with($line, '#')) {
				return false;
			}
		}

		return false;
	}

	/**
	 * Whether every line is a lower-case key or a list item, with at least one key.
	 *
	 * @param  string[]  $lines
	 */
	private static function isYaml(array $lines): bool
	{
		$keys = 0;

		foreach ($lines as $line) {
			if (preg_match('~^\s*(-\s+)?["\']?[a-z][\w.-]*["\']?:(\s|$)~', $line) === 1) {
				$keys++;
			} elseif (preg_match('~^\s*(-\s|#)~', $line) !== 1) {
				return false;
			}
		}

		return $keys > 0;
	}

	/**
	 * Whether every line is a setting, a section or a comment, with at least one setting.
	 *
	 * Keys are all lower or all upper case, as in configuration and language files, so that a line of
	 * explanation ("Files = 644") is not taken for a setting.
	 *
	 * @param  string[]  $lines
	 */
	private static function isIni(array $lines): bool
	{
		$settings = 0;

		foreach ($lines as $line) {
			if (preg_match('~^\s*;?\s*([a-z][a-z\d_.-]+|[A-Z][A-Z\d_. -]+)\s*=~', $line) === 1) {
				$settings++;
			} elseif (preg_match('~^\s*([;#]|\[[^\]]+\]\s*$)~', $line) !== 1) {
				return false;
			}
		}

		return $settings > 0;
	}
}
