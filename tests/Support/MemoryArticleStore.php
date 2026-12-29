<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\CodeLanguages\Tests\Support;

use Joomla\CMS\User\User;
use Yepr\Plugin\Task\CodeLanguages\Html\ArticleText;
use Yepr\Plugin\Task\CodeLanguages\Store\Article;
use Yepr\Plugin\Task\CodeLanguages\Store\ArticleStore;

final class MemoryArticleStore implements ArticleStore
{
    /** @var list<int> */
    public array $saved = [];

    /** @var list<int> */
    public array $failing = [];

    /** @var array<int, Article> */
    private array $articles = [];

    /**
     * @param list<non-empty-list<int>> $groups
     */
    public function __construct(private readonly array $groups)
    {
    }

    public function put(int $id, string $language, string $html, bool $isCheckedOut = false): void
    {
        $this->articles[$id] = new Article($id, 2, $language, 'Article ' . $id, $isCheckedOut, new ArticleText($html, ''));
    }

    public function html(int $id): string
    {
        return $this->articles[$id]->text->intro;
    }

    public function groups(): array
    {
        return $this->groups;
    }

    public function find(int $id): ?Article
    {
        return $this->articles[$id] ?? null;
    }

    public function save(Article $article, ArticleText $text, string $note, ?User $user): void
    {
        if (\in_array($article->id, $this->failing, true)) {
            throw new \RuntimeException('no');
        }

        $this->saved[] = $article->id;
        $this->put($article->id, $article->language, $text->intro);
    }
}
