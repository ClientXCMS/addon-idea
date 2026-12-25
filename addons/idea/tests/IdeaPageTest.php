<?php

use App\Addons\Idea\Models\IdeaComment;
use App\Addons\Idea\Models\IdeaPost;
use App\Models\Admin\Permission;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

require_once __DIR__.'/Fixtures/LoadsIdea.php';

class IdeaPageTest extends TestCase
{
    use LoadsIdea;

    private const COMMENTS_PER_PAGE = 20;

    public function test_the_texts_of_an_idea_keep_their_formatting(): void
    {
        $page = $this->page('**first** <b onclick="x()">raw</b>', '- second', '`third`');

        $page->assertSee('<strong>first</strong> &lt;b', false);
        $page->assertSee('<li>second</li>', false);
        $page->assertSee('<code>third</code>', false);
        $page->assertDontSee('<b onclick', false);
    }

    public function test_an_idea_without_description_nor_answer_is_displayed(): void
    {
        $this->withoutDeprecationHandling();

        $this->page(null, null, 'Hello')->assertSee('Hello');
    }

    #[DataProvider('longTexts')]
    public function test_a_page_full_of_long_texts_is_displayed_whole_at_a_bounded_cost(string $pattern, bool $plain): void
    {
        $this->page('Hello', 'Hello', 'Hello');
        $long = fn (int $length, string $end) => str_repeat($pattern, intdiv($length - 20, strlen($pattern))).' '.$end;
        $texts = [$long(10000, 'End 1'), $long(10000, 'End 2'), $long(5000, 'End 3')];
        $idea = $this->idea(...$texts);
        $before = memory_get_usage();
        memory_reset_peak_usage();
        $start = microtime(true);

        $page = $this->get(route('ideas.show', $idea))->assertOk();

        $this->assertLessThan(3, microtime(true) - $start);
        $this->assertLessThan(20 * 1024 * 1024, memory_get_peak_usage() - $before);
        $this->assertSame([1, 1, self::COMMENTS_PER_PAGE], array_map(fn ($end) => substr_count($page->getContent(), $end), ['End 1', 'End 2', 'End 3']));
        if ($plain) {
            $page->assertSee(nl2br(e($texts[0])), false);
            $page->assertSee(nl2br(e($texts[1])), false);
            $page->assertSee(nl2br(e($texts[2])), false);
        }
    }

    public static function longTexts(): array
    {
        return [
            'quotes' => ['>', true],
            'bullets' => ['+ ', true],
            'stars' => ['*', true],
            'words' => ['A line of text. ', false],
            'lines of quotes' => [str_repeat('>', 20)."a line\n\n", false],
        ];
    }

    public function test_the_administration_of_the_ideas_requires_its_permission(): void
    {
        $idea = $this->idea('Hello', null, 'Hello');

        foreach ([route('admin.ideas.posts.index'), route('admin.ideas.posts.show', $idea), route('admin.ideas.comments.index'), route('admin.ideas.tags.index')] as $url) {
            $this->performAdminAction('GET', $url, [], [Permission::MANAGE_CUSTOMERS])->assertForbidden();
            $this->performAdminAction('GET', $url, [], [Permission::MANAGE_EXTENSIONS])->assertOk();
        }
    }

    private function page(?string $description, ?string $response, string $comment)
    {
        return $this->get(route('ideas.show', $this->idea($description, $response, $comment)))->assertOk();
    }

    private function idea(?string $description, ?string $response, string $comment): IdeaPost
    {
        $idea = IdeaPost::create(['title' => 'An idea', 'description' => $description, 'response' => $response]);
        IdeaComment::insert(array_fill(0, self::COMMENTS_PER_PAGE, ['post_id' => $idea->id, 'content' => $comment, 'created_at' => now(), 'updated_at' => now()]));

        return $idea;
    }
}
