<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;

class PublicSiteTest extends ApiTestCase
{
    public function test_site_returns_public_settings_and_navigation(): void
    {
        $response = $this->getJson('/api/v1/site')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By')
            ->assertJsonPath('data.settings.brand.name_ar', 'قصّة ستوديو')
            ->assertJsonPath('data.settings.brand.name_en', 'Qasah Studio')
            ->assertJsonPath('data.settings.brand.logo.alt_en', 'Qasah Studio logo')
            ->assertJsonPath('data.settings.contact.phone', '+970590000001')
            ->assertJsonPath('data.settings.booking.max_advance_days', 30)
            ->assertJsonCount(5, 'data.navigation.header')
            ->assertJsonCount(5, 'data.navigation.footer_quick')
            ->assertJsonCount(2, 'data.navigation.footer_legal')
            ->assertJsonPath('data.navigation.header.0.url', '/');

        // Private settings never leak; the social image is exposed only as
        // public media data, never as its internal setting key/ID.
        $response->assertJsonMissingPath('data.settings.home_hero')
            ->assertJsonMissingPath('data.settings.brand.contact_email')
            ->assertJsonMissingPath('data.settings.booking.policy_ar')
            ->assertJsonMissingPath('data.settings.seo.og_media_id')
            ->assertJsonStructure(['data' => ['settings' => ['seo' => ['og_media' => ['url', 'alt_ar', 'alt_en']]]]]);
    }

    public function test_home_returns_hero_and_aggregates(): void
    {
        $response = $this->getJson('/api/v1/home')->assertOk();

        $response->assertJsonPath('data.hero.is_active', true)
            ->assertJsonPath('data.hero.primary_cta_url', '/book')
            ->assertJsonPath('data.stats.branches_count', 2)
            ->assertJsonPath('data.stats.barbers_count', 4)
            ->assertJsonPath('data.stats.services_count', 8)
            ->assertJsonCount(3, 'data.featured_packages')
            ->assertJsonCount(4, 'data.top_services')
            ->assertJsonCount(3, 'data.featured_barbers')
            ->assertJsonCount(3, 'data.latest_posts');

        $postSlugs = collect($response->json('data.latest_posts'))->pluck('slug');
        $this->assertTrue($postSlugs->contains('winter-beard-care-guide'));
        $this->assertFalse($postSlugs->contains('eid-grooming-routine'));
    }

    public function test_pages_respect_publishing_rules(): void
    {
        $this->getJson('/api/v1/pages/about')
            ->assertOk()
            ->assertJsonPath('data.slug', 'about')
            ->assertJsonPath('data.title_en', 'About Qasah Studio')
            ->assertJsonStructure(['data' => ['seo' => ['title_ar', 'description_en']]]);

        $this->getJson('/api/v1/pages/does-not-exist')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

        Page::query()->create([
            'slug' => 'draft-page',
            'title_ar' => 'مسودة',
            'body_ar' => 'نص',
            'status' => ContentStatus::Draft->value,
        ]);
        Page::query()->create([
            'slug' => 'future-page',
            'title_ar' => 'مستقبلية',
            'body_ar' => 'نص',
            'status' => ContentStatus::Published->value,
            'published_at' => now()->addDay(),
        ]);
        $deleted = Page::query()->create([
            'slug' => 'deleted-page',
            'title_ar' => 'محذوفة',
            'body_ar' => 'نص',
            'status' => ContentStatus::Published->value,
            'published_at' => now()->subDay(),
        ]);
        $deleted->delete();

        $this->getJson('/api/v1/pages/draft-page')->assertNotFound();
        $this->getJson('/api/v1/pages/future-page')->assertNotFound();
        $this->getJson('/api/v1/pages/deleted-page')->assertNotFound();
    }

    public function test_categories_list_all_types_with_published_counts(): void
    {
        $services = $this->getJson('/api/v1/categories?type=service')->assertOk();
        $services->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.slug', 'haircuts')
            ->assertJsonPath('data.0.published_items_count', 3)
            ->assertJsonPath('data.2.slug', 'packages')
            ->assertJsonPath('data.2.published_items_count', 3)
            ->assertJsonPath('data.3.published_items_count', 3);

        $posts = $this->getJson('/api/v1/categories?type=post')->assertOk();
        $posts->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.slug', 'beard-care')
            ->assertJsonPath('data.0.published_items_count', 1)
            ->assertJsonPath('data.3.slug', 'grooming-tips')
            ->assertJsonPath('data.3.published_items_count', 0);

        // Empty categories stay in the response with a zero count.
        Category::query()->create([
            'type' => 'service',
            'slug' => 'empty-category',
            'name_ar' => 'تصنيف فارغ',
            'sort_order' => 9,
        ]);
        $after = $this->getJson('/api/v1/categories?type=service')->assertOk();
        $after->assertJsonCount(5, 'data');
        $this->assertSame('empty-category', $after->json('data.4.slug'));
        $this->assertSame(0, $after->json('data.4.published_items_count'));

        // A draft post does not count towards its category.
        Post::query()->where('slug', 'eid-grooming-routine')->update(['status' => ContentStatus::Published->value, 'published_at' => now()->subMinute()]);
        $afterPublish = $this->getJson('/api/v1/categories?type=post')->assertOk();
        $afterPublish->assertJsonPath('data.3.published_items_count', 1);

        $this->getJson('/api/v1/categories')->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR');
        $this->getJson('/api/v1/categories?type=other')->assertStatus(422);
    }

    public function test_services_listing_supports_filters_sort_search_and_pagination(): void
    {
        $all = $this->getJson('/api/v1/services')->assertOk();
        $all->assertJsonCount(11, 'data')->assertJsonPath('meta.total', 11);

        $this->getJson('/api/v1/services?type=product')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/services?category=packages')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/services?featured=1')->assertOk()->assertJsonCount(4, 'data');

        $search = $this->getJson('/api/v1/services?q='.urlencode('فيد ناعم'))->assertOk();
        $search->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'skin-fade');

        $cheapest = $this->getJson('/api/v1/services?sort=price_asc&per_page=1')->assertOk();
        $cheapest->assertJsonPath('data.0.slug', 'beard-trim-shape')
            ->assertJsonPath('data.0.price_ils', '25.00')
            ->assertJsonPath('meta.last_page', 11);

        $pageThree = $this->getJson('/api/v1/services?per_page=5&page=3')->assertOk();
        $pageThree->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3);

        // Draft, future-dated and soft-deleted items are hidden from the public catalog.
        $draft = Service::query()->where('slug', 'skin-fade')->firstOrFail()->replicate();
        $draft->slug = 'hidden-service';
        $draft->status = ContentStatus::Draft;
        $draft->published_at = null;
        $draft->save();

        $this->getJson('/api/v1/services')->assertOk()->assertJsonCount(11, 'data');
        $this->getJson('/api/v1/services/hidden-service')->assertNotFound();
    }

    public function test_service_detail_includes_barbers_and_related(): void
    {
        $response = $this->getJson('/api/v1/services/skin-fade')->assertOk();

        $response->assertJsonPath('data.slug', 'skin-fade')
            ->assertJsonPath('data.is_bookable', true)
            ->assertJsonPath('data.price_ils', '50.00')
            ->assertJsonCount(3, 'data.barbers')
            ->assertJsonPath('data.barbers.0.slug', 'tariq-al-khatib');

        $product = $this->getJson('/api/v1/services/argan-beard-oil')->assertOk();
        $product->assertJsonPath('data.is_bookable', false)
            ->assertJsonCount(0, 'data.barbers');
    }

    public function test_branches_return_resolved_weekly_hours_for_regular_period(): void
    {
        $this->freezeLocal('2026-12-21 09:00:00'); // Monday

        $response = $this->getJson('/api/v1/branches')->assertOk();
        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'ramallah-main')
            ->assertJsonCount(7, 'data.0.weekly_hours')
            ->assertJsonPath('data.0.weekly_hours.0.date', '2026-12-21')
            ->assertJsonPath('data.0.weekly_hours.0.day_of_week', 1)
            ->assertJsonPath('data.0.weekly_hours.0.opens_at', '10:00')
            ->assertJsonPath('data.0.weekly_hours.0.closes_at', '22:00')
            ->assertJsonPath('data.0.weekly_hours.0.spans_next_day', false)
            ->assertJsonPath('data.0.weekly_hours.0.period_slug', 'regular')
            ->assertJsonPath('data.0.weekly_hours.4.day_of_week', 5)
            ->assertJsonPath('data.0.weekly_hours.4.opens_at', '14:00')
            ->assertJsonPath('data.0.weekly_hours.4.closes_at', '22:00');
    }

    public function test_branches_switch_to_ramadan_and_eid_hours(): void
    {
        $this->freezeLocal('2027-02-10 12:00:00'); // Wednesday inside Ramadan

        $ramadan = $this->getJson('/api/v1/branches')->assertOk();
        $ramadan->assertJsonPath('data.0.weekly_hours.0.date', '2027-02-10')
            ->assertJsonPath('data.0.weekly_hours.0.opens_at', '16:00')
            ->assertJsonPath('data.0.weekly_hours.0.closes_at', '00:30')
            ->assertJsonPath('data.0.weekly_hours.0.spans_next_day', true)
            ->assertJsonPath('data.0.weekly_hours.0.period_slug', 'ramadan-1448')
            ->assertJsonPath('data.0.weekly_hours.6.date', '2027-02-16');

        $this->freezeLocal('2027-03-10 09:00:00'); // Eid Al-Fitr day 1
        $eid = $this->getJson('/api/v1/branches')->assertOk();
        $eid->assertJsonPath('data.0.weekly_hours.0.opens_at', '10:00')
            ->assertJsonPath('data.0.weekly_hours.0.closes_at', '23:00')
            ->assertJsonPath('data.0.weekly_hours.0.spans_next_day', false)
            ->assertJsonPath('data.0.weekly_hours.0.period_slug', 'eid-al-fitr-1448');
    }

    public function test_barbers_support_branch_service_and_featured_filters(): void
    {
        $this->getJson('/api/v1/barbers')->assertOk()->assertJsonCount(4, 'data');

        $ramallahId = Branch::query()->where('slug', 'ramallah-main')->value('id');
        $ramallah = $this->getJson('/api/v1/barbers?branch_id='.$ramallahId)->assertOk();
        $ramallah->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'tariq-al-khatib')
            ->assertJsonPath('data.1.slug', 'kareem-mansour');

        $skinFade = Service::query()->where('slug', 'skin-fade')->firstOrFail();
        $this->getJson('/api/v1/barbers?service_id='.$skinFade->id)->assertOk()->assertJsonCount(3, 'data');

        $kids = Service::query()->where('slug', 'kids-haircut')->firstOrFail();
        $kidsBarbers = $this->getJson('/api/v1/barbers?service_id='.$kids->id)->assertOk();
        $kidsBarbers->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'yousef-nasser');

        $this->getJson('/api/v1/barbers?featured=1')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/barbers?service_id=99999')->assertStatus(422);
    }

    public function test_posts_listing_and_detail_hide_drafts_and_include_related(): void
    {
        $list = $this->getJson('/api/v1/posts')->assertOk();
        $list->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.slug', 'ramadan-eid-hours');
        $slugs = collect($list->json('data'))->pluck('slug');
        $this->assertFalse($slugs->contains('eid-grooming-routine'));

        $this->getJson('/api/v1/posts/eid-grooming-routine')->assertNotFound();

        $search = $this->getJson('/api/v1/posts?q='.urlencode('اللحية في الشتاء'))->assertOk();
        $search->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/posts?category=hair-trends')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'summer-haircut-trends');

        // Add a second published post to the same category to verify related posts.
        $original = Post::query()->where('slug', 'winter-beard-care-guide')->firstOrFail();
        $sibling = $original->replicate();
        $sibling->slug = 'beard-care-sibling';
        $sibling->title_ar = 'مقال شقيق';
        $sibling->status = ContentStatus::Published;
        $sibling->published_at = now()->subHour();
        $sibling->save();

        $detail = $this->getJson('/api/v1/posts/winter-beard-care-guide')->assertOk();
        $detail->assertJsonPath('data.slug', 'winter-beard-care-guide')
            ->assertJsonCount(1, 'data.related')
            ->assertJsonPath('data.related.0.slug', 'beard-care-sibling');
    }

    public function test_sitemap_lists_only_published_content(): void
    {
        $response = $this->getJson('/api/v1/sitemap')->assertOk();
        $response->assertJsonCount(3, 'data.pages')
            ->assertJsonCount(3, 'data.posts')
            ->assertJsonCount(11, 'data.services');

        $postSlugs = collect($response->json('data.posts'))->pluck('slug');
        $this->assertFalse($postSlugs->contains('eid-grooming-routine'));
    }

    public function test_error_envelopes_for_404_405_and_locale_switching(): void
    {
        $this->getJson('/api/v1/not-a-real-route')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonStructure(['meta' => ['request_id']]);

        $this->deleteJson('/api/v1/home')
            ->assertStatus(405)
            ->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');

        $arabic = $this->withHeader('Accept-Language', 'ar')->getJson('/api/v1/categories')->assertStatus(422);
        $english = $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/categories')->assertStatus(422);

        $this->assertNotSame($arabic->json('message'), $english->json('message'));
        $this->assertStringContainsString('type', implode(' ', array_keys($english->json('errors'))));
    }
}
