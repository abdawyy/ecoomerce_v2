<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PageView;
use App\Services\AnalyticsService;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Concerns\CreatesStorefrontCatalog;
use Tests\TestCase;

class AnalyticsBotFilterTest extends TestCase
{
    use CreatesStorefrontCatalog;
    use RefreshDatabase;

    private string $browser = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    public function test_known_bots_are_not_recorded(): void
    {
        foreach (['Mozilla/5.0 (compatible; Googlebot/2.1)', 'curl/8.4.0'] as $agent) {
            $this->withHeaders(['User-Agent' => $agent])->get('/contact')->assertOk();
        }

        $this->assertDatabaseCount('page_views', 0);
        $this->assertSame(0, app(AnalyticsService::class)->liveVisitorCount());
    }

    public function test_contact_view_is_recorded_only_after_presence_ping(): void
    {
        $this->withHeaders(['User-Agent' => $this->browser])->get('/contact')->assertOk();

        $this->assertDatabaseCount('page_views', 0);

        $this->withHeaders(['User-Agent' => $this->browser])
            ->post('/analytics/presence')
            ->assertNoContent();

        $this->assertDatabaseHas('page_views', ['page_key' => 'contact']);
        $this->assertSame(1, app(AnalyticsService::class)->liveVisitorCount());
    }

    public function test_fast_navigation_flushes_every_pending_page(): void
    {
        $product = $this->makeProduct(null, ['slug' => 'linen-dress']);
        $this->makeSize($product);

        $this->withHeaders(['User-Agent' => $this->browser])->get('/')->assertOk();
        $this->withHeaders(['User-Agent' => $this->browser])->get('/contact')->assertOk();
        $this->withHeaders(['User-Agent' => $this->browser])->get(route('product.show', $product->id))->assertOk();

        $this->assertDatabaseCount('page_views', 0);
        $this->assertDatabaseCount('product_views', 0);

        $this->withHeaders(['User-Agent' => $this->browser])
            ->post('/analytics/presence')
            ->assertNoContent();

        $this->assertDatabaseHas('page_views', ['page_key' => 'home']);
        $this->assertDatabaseHas('page_views', ['page_key' => 'contact']);
        $this->assertDatabaseHas('page_views', ['page_key' => 'product']);
        $this->assertDatabaseHas('product_views', ['product_id' => $product->id]);
    }

    public function test_ping_without_session_records_nothing(): void
    {
        $request = Request::create('/analytics/presence', 'POST');
        $request->headers->set('User-Agent', $this->browser);

        app(\App\Http\Controllers\AnalyticsController::class)
            ->pingPresence($request, app(AnalyticsService::class));

        $this->assertDatabaseCount('page_views', 0);
        $this->assertSame(0, app(AnalyticsService::class)->liveVisitorCount());
    }

    public function test_presence_ping_rejects_invalid_csrf_token(): void
    {
        $this->withHeaders(['User-Agent' => $this->browser])->get('/contact')->assertOk();

        $this->app['env'] = 'local';

        $this->withHeaders(['User-Agent' => $this->browser])
            ->post('/analytics/presence', ['_token' => 'invalid-token'])
            ->assertStatus(419);

        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_repeated_ping_does_not_duplicate_flushed_views(): void
    {
        $this->withHeaders(['User-Agent' => $this->browser])->get('/contact')->assertOk();
        $this->withHeaders(['User-Agent' => $this->browser])->post('/analytics/presence')->assertNoContent();
        $this->withHeaders(['User-Agent' => $this->browser])->post('/analytics/presence')->assertNoContent();

        $this->assertSame(1, PageView::query()->where('page_key', 'contact')->count());
    }

    public function test_purge_removes_contact_only_sessions_and_keeps_mixed_sessions(): void
    {
        PageView::query()->create([
            'page_key' => 'contact',
            'path' => 'contact',
            'session_id' => 'bot-session',
            'viewed_at' => now(),
        ]);
        PageView::query()->create([
            'page_key' => 'contact',
            'path' => 'contact',
            'session_id' => 'shopper-session',
            'viewed_at' => now(),
        ]);
        PageView::query()->create([
            'page_key' => 'home',
            'path' => '/',
            'session_id' => 'shopper-session',
            'viewed_at' => now(),
        ]);

        $this->artisan('analytics:purge-contact-bots')->assertSuccessful();

        $this->assertDatabaseMissing('page_views', ['session_id' => 'bot-session']);
        $this->assertDatabaseHas('page_views', ['session_id' => 'shopper-session', 'page_key' => 'contact']);
        $this->assertDatabaseHas('page_views', ['session_id' => 'shopper-session', 'page_key' => 'home']);
    }

    public function test_analytics_page_explains_javascript_counting_rule(): void
    {
        $admin = Admin::query()->create([
            'username' => 'super-analytics',
            'email' => 'super-analytics@example.com',
            'password' => bcrypt('secret12'),
            'is_active' => true,
            'is_hidden' => false,
            'role_id' => AdminAccess::roleId(AdminAccess::SUPER),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee(__('analytics.js_visit_rule'));

        $this->withSession(['locale' => 'ar'])
            ->actingAs($admin, 'admin')
            ->get(route('admin.analytics'))
            ->assertOk()
            ->assertSee(__('analytics.js_visit_rule', [], 'ar'));
    }
}
