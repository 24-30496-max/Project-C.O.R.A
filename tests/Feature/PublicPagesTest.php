<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_load(): void
    {
        foreach (['home', 'about', 'how', 'features', 'versions', 'screenshots', 'articles.index', 'faq', 'contact', 'testimonials', 'login', 'register'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_every_seeded_article_page_loads(): void
    {
        $this->assertGreaterThanOrEqual(5, Article::count());

        foreach (Article::all() as $article) {
            $this->get(route('articles.show', $article))->assertOk()->assertSee($article->title);
        }
    }

    public function test_first_faq_is_the_power_off_question(): void
    {
        $this->get(route('faq'))->assertOk()->assertSeeInOrder(['What happens if the power is off?', 'How will I be told about a problem?']);
    }

    public function test_unknown_article_is_a_friendly_404(): void
    {
        $this->get('/articles/does-not-exist')->assertNotFound();
    }

    public function test_article_search_filters_results(): void
    {
        $this->get(route('articles.index', ['q' => 'MQ-135']))->assertOk()->assertSee('MQ-135')->assertDontSee('Why lettuce suits');
    }

    public function test_html_in_article_body_is_not_rendered(): void
    {
        $article = Article::first();
        $article->update(['body' => "Safe text <script>alert('x')</script> and more text to pass the length rules."]);

        $this->get(route('articles.show', $article))->assertOk()->assertDontSee("<script>alert('x')</script>", false);
    }

    public function test_pages_carry_security_headers(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_page_views_are_recorded(): void
    {
        $this->get(route('faq'))->assertOk();

        $this->assertDatabaseHas('page_views', ['path' => '/faq']);
    }
}
