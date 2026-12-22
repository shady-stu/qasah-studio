<?php

namespace Tests\Feature;

use App\Models\NavigationItem;

class AdminNavigationTest extends ApiTestCase
{
    public function test_navigation_tree_and_location_filter(): void
    {
        $this->actingAsAdmin();

        $tree = $this->getJson('/api/v1/admin/navigation-items')->assertOk();
        $tree->assertJsonPath('success', true);
        $header = collect($tree->json('data'))->where('location', 'header')->values();
        $this->assertNotEmpty($header);

        $this->getJson('/api/v1/admin/navigation-items?location=footer_legal')->assertOk()
            ->assertJsonPath('data.0.location', 'footer_legal');

        $this->getJson('/api/v1/admin/navigation-items?location=bogus')
            ->assertStatus(422)->assertJsonStructure(['errors' => ['location']]);
    }

    public function test_admin_can_create_update_nested_header_items_and_delete(): void
    {
        $this->actingAsAdmin();

        // Parent item.
        $parent = $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'header',
            'label_ar' => 'الخدمات',
            'label_en' => 'Services',
            'url' => '/services',
        ])->assertCreated();

        $parent->assertJsonPath('data.item.location', 'header')
            ->assertJsonPath('data.item.url', '/services')
            ->assertJsonPath('data.item.target', 'self')
            ->assertJsonPath('data.item.is_active', true)
            ->assertJsonPath('data.item.children', []);
        $parentId = $parent->json('data.item.id');

        // Child item under header parent.
        $child = $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'header',
            'parent_id' => $parentId,
            'label_ar' => 'قصّة شعر',
            'url' => '/services/haircuts',
            'target' => 'self',
        ])->assertCreated();
        $child->assertJsonPath('data.item.parent_id', $parentId);

        // Tree now nests the child.
        $tree = $this->getJson('/api/v1/admin/navigation-items?location=header')->assertOk();
        $node = collect($tree->json('data'))->firstWhere('id', $parentId);
        $this->assertSame($child->json('data.item.id'), $node['children'][0]['id']);

        // Parent rejections: second-level nesting, non-header parent, self-parent.
        $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'header',
            'parent_id' => $child->json('data.item.id'),
            'label_ar' => 'ثالث',
            'url' => '/x',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['parent_id']]);

        $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'footer_quick',
            'parent_id' => $parentId,
            'label_ar' => 'تذييل',
            'url' => '/about',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['parent_id']]);

        $this->patchJson('/api/v1/admin/navigation-items/'.$parentId, ['parent_id' => $parentId])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['parent_id']]);

        // A parent with children cannot be moved under another parent.
        $other = $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'header', 'label_ar' => 'أخرى', 'url' => '/about',
        ])->assertCreated();
        $this->patchJson('/api/v1/admin/navigation-items/'.$parentId, ['parent_id' => $other->json('data.item.id')])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['parent_id']]);

        // Moving a parent out of the header would orphan its visible children.
        $this->patchJson('/api/v1/admin/navigation-items/'.$parentId, ['location' => 'footer_quick'])
            ->assertStatus(422)->assertJsonStructure(['errors' => ['location']]);
        $this->assertDatabaseHas('navigation_items', ['id' => $parentId, 'location' => 'header']);

        // Update label/url/target.
        $this->patchJson('/api/v1/admin/navigation-items/'.$parentId, [
            'label_ar' => 'خدماتنا',
            'url' => 'https://example.com/services',
            'target' => 'blank',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.item.label_ar', 'خدماتنا')
            ->assertJsonPath('data.item.url', 'https://example.com/services')
            ->assertJsonPath('data.item.target', 'blank')
            ->assertJsonPath('data.item.is_active', false);

        // Delete child then parent.
        $this->deleteJson('/api/v1/admin/navigation-items/'.$child->json('data.item.id'))->assertNoContent();
        $this->deleteJson("/api/v1/admin/navigation-items/{$parentId}")->assertNoContent();
        $this->assertDatabaseMissing('navigation_items', ['id' => $parentId]);
    }

    public function test_url_rules_and_location_rules(): void
    {
        $this->actingAsAdmin();

        $valid = ['/services', '/', 'https://example.com/page', 'https://qasahstudio.ps'];
        foreach ($valid as $index => $url) {
            $this->postJson('/api/v1/admin/navigation-items', [
                'location' => 'footer_quick',
                'label_ar' => 'رابط '.$index,
                'url' => $url,
            ])->assertCreated();
        }

        $invalid = ['services', '//evil.example', 'http://insecure.example', 'https://bad url', '/has space', 'javascript:alert(1)'];
        foreach ($invalid as $url) {
            $this->postJson('/api/v1/admin/navigation-items', [
                'location' => 'footer_quick',
                'label_ar' => 'رابط خاطئ',
                'url' => $url,
            ])->assertStatus(422)->assertJsonStructure(['errors' => ['url']]);
        }

        $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'sidebar', 'label_ar' => 'x', 'url' => '/x',
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['location']]);

        // URL is trimmed before validation.
        $trimmed = $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'footer_quick', 'label_ar' => 'مسافات', 'url' => ' /contact ',
        ])->assertCreated();
        $this->assertSame('/contact', $trimmed->json('data.item.url'));
    }

    public function test_reorder_requires_a_complete_payload_and_one_nesting_level(): void
    {
        $this->actingAsAdmin();

        $items = NavigationItem::query()->where('location', 'header')->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $items->count());

        $base = $items->map(fn ($item, $i) => [
            'id' => $item->id,
            'parent_id' => null,
            'sort_order' => $items->count() - $i,
        ])->values()->all();

        // Complete payload reorders the header.
        $response = $this->putJson('/api/v1/admin/navigation-items/reorder', [
            'location' => 'header',
            'items' => $base,
        ])->assertOk();

        $first = $response->json('data.0.id');
        $this->assertSame($items->last()->id, $first);

        // Missing an item is rejected.
        $this->putJson('/api/v1/admin/navigation-items/reorder', [
            'location' => 'header',
            'items' => array_slice($base, 0, 1),
        ])->assertStatus(422)->assertJsonStructure(['errors' => ['items']]);

        // Unknown IDs are rejected.
        $bogus = $base;
        $bogus[0]['id'] = 999999;
        $this->putJson('/api/v1/admin/navigation-items/reorder', [
            'location' => 'header', 'items' => $bogus,
        ])->assertStatus(422);

        // Two-level nesting is rejected.
        $deep = $base;
        if (count($deep) >= 2) {
            $deep[0]['parent_id'] = $deep[1]['id'];
            $deep[1]['parent_id'] = $deep[0]['id'];
            $this->putJson('/api/v1/admin/navigation-items/reorder', [
                'location' => 'header', 'items' => $deep,
            ])->assertStatus(422);
        }

        // Footer items cannot be nested.
        $footer = NavigationItem::query()->where('location', 'footer_quick')->get();
        if ($footer->count() >= 2) {
            $payload = $footer->map(fn ($item, $i) => [
                'id' => $item->id, 'parent_id' => $i === 0 ? null : $footer->first()->id, 'sort_order' => $i,
            ])->values()->all();
            $this->putJson('/api/v1/admin/navigation-items/reorder', [
                'location' => 'footer_quick', 'items' => $payload,
            ])->assertStatus(422);
        }
    }

    public function test_navigation_requires_authentication_and_is_admin_only(): void
    {
        $this->getJson('/api/v1/admin/navigation-items')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');

        // Editors do not have the navigation.manage permission.
        $this->actingAsEditor();
        $this->getJson('/api/v1/admin/navigation-items')->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'footer_legal', 'label_ar' => 'سياسة', 'url' => '/privacy',
        ])->assertForbidden();

        // Admins still can.
        $this->actingAsAdmin();
        $this->postJson('/api/v1/admin/navigation-items', [
            'location' => 'footer_legal', 'label_ar' => 'سياسة', 'url' => '/privacy',
        ])->assertCreated();
    }
}
