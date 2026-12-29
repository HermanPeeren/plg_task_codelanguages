<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\CodeLanguages\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;
use Yepr\Plugin\Task\CodeLanguages\Run\Corrections;
use Yepr\Plugin\Task\CodeLanguages\Run\Labeller;
use Yepr\Plugin\Task\CodeLanguages\Run\SuggestionList;
use Yepr\Plugin\Task\CodeLanguages\Run\TimeBudget;
use Yepr\Plugin\Task\CodeLanguages\Store\NoTranslationQueue;
use Yepr\Plugin\Task\CodeLanguages\Store\TranslationQueue;
use Yepr\Plugin\Task\CodeLanguages\Tests\Support\MemoryArticleStore;

final class LabellerTest extends TestCase
{
    private const PHP = '<pre><code>$x = 1;</code></pre>';

    /** @var list<string> */
    private array $log = [];

    public function testTranslationsGetTheLanguageOfTheOriginal(): void
    {
        $store = new MemoryArticleStore([[1, 2]]);
        $store->put(1, 'en-GB', self::PHP);
        $store->put(2, 'nl-NL', '<pre><code>vertaald</code></pre>');

        self::assertTrue($this->labeller($store)->label(Corrections::fromText(''), new TimeBudget(9), null));
        self::assertSame('<pre class="language-php"><code>vertaald</code></pre>', $store->html(2));
    }

    public function testTranslationGetsALanguageTheOriginalAlreadyHas(): void
    {
        $store = new MemoryArticleStore([[1, 2]]);
        $store->put(1, 'en-GB', '<pre><code class="language-sh">x</code></pre>');
        $store->put(2, 'nl-NL', '<pre><code>x</code></pre>');
        $this->labeller($store)->label(Corrections::fromText(''), new TimeBudget(9), null);

        self::assertSame([2], $store->saved);
        self::assertSame('<pre class="language-bash"><code>x</code></pre>', $store->html(2));
    }

    public function testLeavesATranslationWithOtherBlocksAlone(): void
    {
        $store = new MemoryArticleStore([[1, 2]]);
        $store->put(1, 'en-GB', self::PHP);
        $store->put(2, 'nl-NL', self::PHP . self::PHP);
        $this->labeller($store)->label(Corrections::fromText(''), new TimeBudget(9), null);

        self::assertSame([1], $store->saved);
        self::assertStringContainsString('Article 2 (nl-NL)', $this->log[0]);
    }

    public function testCorrectionsWin(): void
    {
        $store = new MemoryArticleStore([[1], [3]]);
        $store->put(1, 'en-GB', self::PHP . self::PHP);
        $store->put(3, 'en-GB', self::PHP);
        $this->labeller($store)->label(Corrections::fromText("1.2 = JS\n3.1: skip\n"), new TimeBudget(9), null);

        self::assertSame(
            '<pre class="language-php"><code>$x = 1;</code></pre><pre class="language-javascript"><code>$x = 1;</code></pre>',
            $store->html(1)
        );
        self::assertSame(self::PHP, $store->html(3));
    }

    public function testReportsCorrectionsItCannotRead(): void
    {
        self::assertSame(['1.2 php', 'x = php'], Corrections::fromText("1.2 php\nx = php\n4.1 = php")->unread);
    }

    public function testRunsOutOfTimeAndGoesOn(): void
    {
        $store = new MemoryArticleStore([[1], [2], [3]]);

        foreach ([1, 2, 3] as $id) {
            $store->put($id, 'en-GB', self::PHP);
        }

        $runs = 1;

        while (!$this->labeller($store)->label(Corrections::fromText(''), new TimeBudget(0), null)) {
            $runs++;
        }

        self::assertSame([1, 2, 3], $store->saved);
        self::assertSame(3, $runs);
    }

    public function testGoesOnAfterAnArticleThatCannotBeSaved(): void
    {
        $store = new MemoryArticleStore([[1], [2], [3]]);
        $store->put(1, 'en-GB', self::PHP);
        $store->put(2, 'en-GB', self::PHP, true);
        $store->put(3, 'en-GB', self::PHP);
        $store->failing = [1];

        self::assertTrue($this->labeller($store)->label(Corrections::fromText(''), new TimeBudget(9), null));
        self::assertSame([3], $store->saved);
        self::assertStringContainsString('1 article(s) saved in this run, 2 skipped', (string) end($this->log));
    }

    public function testDoesNotSaveAnOriginalWhenThatUnpublishesTranslations(): void
    {
        $store = new MemoryArticleStore([[1, 2]]);
        $store->put(1, 'en-GB', self::PHP);
        $store->put(2, 'nl-NL', self::PHP);
        $queue = $this->createStub(TranslationQueue::class);
        $queue->method('savingUnpublishes')->willReturnCallback(static fn (int $id): bool => $id === 1);
        $queue->method('keepTranslations')->willReturnCallback(static fn (int $id, callable $save) => $save());

        self::assertTrue($this->labeller($store, $queue)->label(Corrections::fromText(''), new TimeBudget(9), null));
        self::assertSame([2], $store->saved);
        self::assertStringContainsString('Article 1 (en-GB)', $this->log[0]);
    }

    public function testListsWithoutSaving(): void
    {
        $path  = (string) tempnam(sys_get_temp_dir(), 'list');
        $store = new MemoryArticleStore([[1, 2]]);
        $store->put(1, 'en-GB', self::PHP . '<pre>=1 <b>x</b></pre><pre class="language-css"><code>x</code></pre>');
        $store->put(2, 'nl-NL', $store->html(1));
        $this->labeller($store)->suggest(Corrections::fromText(''), new SuggestionList($path));
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        unlink($path);

        self::assertIsArray($lines);
        self::assertCount(3, $lines);
        self::assertStringStartsWith('1.1;php;', $lines[1]);
        self::assertStringStartsWith('1.2;skip;', $lines[2]);
        self::assertStringEndsWith(";'=1 x" . '"', str_replace("\"'=", "'=", $lines[2]));
        self::assertSame([], $store->saved);
    }

    private function labeller(MemoryArticleStore $store, TranslationQueue $queue = new NoTranslationQueue()): Labeller
    {
        return new Labeller($store, $queue, new LanguageDetector(), function (string $message, string $priority): void {
            $this->log[] = $message;
        });
    }
}
