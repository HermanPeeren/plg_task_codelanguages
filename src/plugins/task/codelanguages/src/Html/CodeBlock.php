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
 * One <pre> element of an article.
 */
final class CodeBlock
{
	/**
	 * Tags that may go when a highlighter colours the text: it replaces them by its own anyway.
	 */
	private const COLOURING = ['code', 'em', 'span', 'br'];

	/**
	 * @param  string  $open   The opening <pre> tag.
	 * @param  string  $inner  What is between the tags.
	 * @param  string  $close  The closing tag.
	 */
	public function __construct(private readonly string $open, private readonly string $inner, private readonly string $close)
	{
	}

	/**
	 * The language the block already has where a highlighter finds it, null when it has none.
	 */
	public function language(): ?string
	{
		$marked = $this->open . implode('', $this->codeTags());

		return preg_match('~\sclass\s*=\s*["\'][^"\']*\blanguage-([\w+-]+)~i', $marked, $match) === 1 ? $match[1] : null;
	}

	/**
	 * A language given in another way, by GitHub (lang="text") or another highlighter (lang-powershell).
	 */
	public function hint(): ?string
	{
		if (preg_match('~\sclass\s*=\s*["\'][^"\']*\blang-([\w+-]+)~i', $this->open . implode('', $this->codeTags()), $match) === 1) {
			return LanguageDetector::canonical($match[1]);
		}

		return preg_match('~\slang\s*=\s*["\'](text|plain)["\']~i', $this->open) === 1 ? Suggestion::PLAIN : null;
	}

	/**
	 * The text as the reader sees it.
	 */
	public function text(): string
	{
		$text = strip_tags((string) preg_replace('~<br\s*/?>~i', "\n", $this->inner));

		return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	}

	/**
	 * Whether the block has markup that highlighting would lose, such as a link or bold text.
	 */
	public function hasFormatting(): bool
	{
		preg_match_all('~<([a-z][a-z\d]*)\b~i', $this->inner, $matches);

		return array_diff(array_map('strtolower', $matches[1]), self::COLOURING) !== [];
	}

	/**
	 * The block with its language set the way TinyMCE does: <pre class="language-php"><code>.
	 *
	 * Other attributes and classes stay. A highlighter works on one <code> and on its text, so the
	 * code is put in one <code> element and a <br> becomes the line break it stands for.
	 */
	public function withLanguage(string $language): string
	{
		return $this->openWith('language-' . $language) . $this->oneCodeElement() . $this->close;
	}

	/**
	 * The block as it is.
	 */
	public function __toString(): string
	{
		return $this->open . $this->inner . $this->close;
	}

	/**
	 * @return  string[]  The opening tags of the <code> elements.
	 */
	private function codeTags(): array
	{
		preg_match_all('~<code\b[^>]*>~i', $this->inner, $matches);

		return $matches[0];
	}

	private function openWith(string $class): string
	{
		if (preg_match('~\sclass\s*=\s*(["\'])(.*?)\1~is', $this->open, $match) === 1) {
			$classes = trim(trim($match[2]) . ' ' . $class);

			return str_replace($match[0], ' class=' . $match[1] . $classes . $match[1], $this->open);
		}

		return '<pre class="' . $class . '"' . substr($this->open, \strlen('<pre'));
	}

	private function oneCodeElement(): string
	{
		$tags = $this->codeTags();

		if (\count($tags) === 1) {
			$inner = $this->inner;
		} else {
			$text = (string) preg_replace('~</?code\b[^>]*>~i', '', $this->inner);

			// A line break right after <pre> is not shown, but after <code> it would be.
			$inner = ($tags[0] ?? '<code>') . preg_replace('~\A\r?\n~', '', $text) . '</code>';
		}

		// At the very end a <br> shows nothing.
		$inner = (string) preg_replace('~(<br\s*/?>\s*)+</code>~i', '</code>', $inner);

		return (string) preg_replace('~<br\s*/?>~i', "\n", $inner);
	}
}
