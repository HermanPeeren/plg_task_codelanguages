<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\CodeLanguages\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;

final class ArticleTextTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function blocks(): array
    {
        return [
            'plain'        => ['<pre><code>a &lt;b&gt;</code></pre>', '<pre class="language-php"><code>a &lt;b&gt;</code></pre>'],
            'with a class' => [
                '<pre class="notranslate" lang="text"><code class="notranslate">a</code></pre>',
                '<pre class="notranslate language-php" lang="text"><code class="notranslate">a</code></pre>',
            ],
            'with a style'      => [
                '<pre style="line-height: 1;"><code>a</code></pre>',
                '<pre class="language-php" style="line-height: 1;"><code>a</code></pre>',
            ],
            'without code'      => ["<pre>\na\nb</pre>", "<pre class=\"language-php\"><code>a\nb</code></pre>"],
            'code per line'     => ['<pre><code>a</code><br /><code>b</code></pre>', "<pre class=\"language-php\"><code>a\nb</code></pre>"],
            'break at the end'  => ['<pre><code>a<br /></code></pre>', '<pre class="language-php"><code>a</code></pre>'],
            'has a language'    => ['<pre><code class="language-bash">a</code></pre>', '<pre><code class="language-bash">a</code></pre>'],
            'language on pre'   => ['<pre class="language-css"><code>a</code></pre>', '<pre class="language-css"><code>a</code></pre>'],
            'with a link in it' => ['<pre>See <a href="#">this</a></pre>', '<pre>See <a href="#">this</a></pre>'],
        ];
    }

    #[DataProvider('blocks')]
    public function testSetsTheLanguage(string $before, string $after): void
    {
        self::assertSame($after, (new ArticleText($before, ''))->withLanguages(['php'])->intro);
    }

    public function testNumbersTheBlocksThroughBothTexts(): void
    {
        $text = new ArticleText('<p>x</p><pre>1</pre><pre>2</pre>', '<pre>3</pre><p>$1 \\1</p>');
        $new  = $text->withLanguages([1 => 'css', 2 => 'sql']);

        self::assertCount(3, $text->blocks());
        self::assertSame('<p>x</p><pre>1</pre><pre class="language-css"><code>2</code></pre>', $new->intro);
        self::assertSame('<pre class="language-sql"><code>3</code></pre><p>$1 \\1</p>', $new->full);
    }

    public function testSecondTimeChangesNothing(): void
    {
        $once = (new ArticleText('<pre>1</pre>', ''))->withLanguages(['css']);

        self::assertTrue($once->withLanguages(['php'])->equals($once));
    }

    public function testReadsTheTextAndTheHintOfABlock(): void
    {
        $block = (new ArticleText('<pre><code class="lang-powershell"><span class="hljs-x">a</span><br>&lt;b&gt;</code></pre>', ''))->blocks()[0];

        self::assertSame("a\n<b>", $block->text());
        self::assertSame('powershell', $block->hint());
        self::assertNull($block->language());
    }
}
