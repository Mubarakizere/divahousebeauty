<?php

namespace Tests\Feature;

use App\Jobs\ProcessBulkImageJob;
use App\Models\Brand;
use App\Models\BulkImportBatch;
use App\Models\BulkImportItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogAndImportsTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        return $app;
    }

    private function createUsers(): array
    {
        $admin = User::create([
            'name' => 'Admin Boss',
            'email' => 'admin@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $customer = User::create([
            'name' => 'Regular Customer',
            'email' => 'customer@divahouse.test',
            'password' => bcrypt('password123'),
            'role' => 'customer',
        ]);

        return [$admin, $customer];
    }

    public function test_non_admin_cannot_access_catalog_and_import_routes(): void
    {
        [, $customer] = $this->createUsers();

        $this->actingAs($customer)->get(route('admin.categories.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.brands.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.bulk-import.index'))->assertStatus(403);
        $this->actingAs($customer)->get(route('admin.products.import'))->assertStatus(403);
    }

    public function test_categories_crud_filters_and_bulk_delete(): void
    {
        [$admin] = $this->createUsers();

        $skincare = Category::create(['name' => 'Skincare']);
        $fragrance = Category::create(['name' => 'Fragrance']);
        $haircare = Category::create(['name' => 'Hair Care']);

        Product::create([
            'name' => 'Hydrating Serum',
            'express_price' => 25000,
            'shipping_type' => 'express_only',
            'stock' => 10,
            'category_id' => $skincare->id,
        ]);

        // Index + filters + sort
        $this->actingAs($admin)
            ->get(route('admin.categories.index', ['sort' => 'products_desc']))
            ->assertOk()
            ->assertSee('Skincare')
            ->assertSee('Fragrance');

        $this->actingAs($admin)
            ->get(route('admin.categories.index', ['search' => 'Frag']))
            ->assertOk()
            ->assertSee('Fragrance')
            ->assertDontSee('Skincare');

        // Create & edit
        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Body Oils'])
            ->assertRedirect(route('admin.categories.index'));

        $bodyOils = Category::where('name', 'Body Oils')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.categories.edit', $bodyOils))
            ->assertOk()
            ->assertSee('Body Oils');

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $bodyOils), ['name' => 'Body Oils Luxe'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['id' => $bodyOils->id, 'name' => 'Body Oils Luxe']);

        // Delete single category via destroy
        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $bodyOils->fresh()))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $bodyOils->id]);

        // Bulk delete
        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.bulk'), [
                'action' => 'delete',
                'category_ids' => [$fragrance->id, $haircare->id],
            ])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $fragrance->id]);
        $this->assertDatabaseMissing('categories', ['id' => $haircare->id]);
        $this->assertDatabaseHas('categories', ['id' => $skincare->id]);
    }

    public function test_brands_hierarchy_category_inheritance_and_bulk_delete(): void
    {
        [$admin] = $this->createUsers();

        $skincare = Category::create(['name' => 'Skincare']);
        $makeup = Category::create(['name' => 'Makeup']);

        $parent = Brand::create([
            'name' => 'CeraVe',
            'category_id' => $skincare->id,
        ]);

        // Creating a sub-brand forces child category_id to match parent's category_id
        $this->actingAs($admin)
            ->get(route('admin.brands.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.brands.store'), [
                'name' => 'CeraVe SA Line',
                'category_id' => $makeup->id,
                'parent_id' => $parent->id,
            ])
            ->assertRedirect(route('admin.brands.index'));

        $child = Brand::where('name', 'CeraVe SA Line')->firstOrFail();
        $this->assertEquals($skincare->id, $child->category_id);
        $this->assertEquals($parent->id, $child->parent_id);

        // Index with hierarchy filter & search
        $this->actingAs($admin)
            ->get(route('admin.brands.index', ['hierarchy' => 'sub_brand']))
            ->assertOk()
            ->assertSee('CeraVe SA Line');

        $this->actingAs($admin)
            ->get(route('admin.brands.index', ['hierarchy' => 'top_level', 'category_id' => $skincare->id]))
            ->assertOk()
            ->assertSee('CeraVe')
            ->assertDontSee('CeraVe SA Line');

        // Edit & self-parent validation error
        $this->actingAs($admin)
            ->get(route('admin.brands.edit', $parent))
            ->assertOk()
            ->assertSee('Brand Snapshot');

        $this->actingAs($admin)
            ->from(route('admin.brands.edit', $parent))
            ->put(route('admin.brands.update', $parent), [
                'name' => 'CeraVe',
                'category_id' => $skincare->id,
                'parent_id' => $parent->id,
            ])
            ->assertSessionHasErrors('parent_id');

        // Bulk delete parent detaches child instead of failing
        $this->actingAs($admin)
            ->post(route('admin.brands.bulk'), [
                'action' => 'delete',
                'ids' => [$parent->id],
            ])
            ->assertRedirect(route('admin.brands.index'));

        $this->assertDatabaseMissing('brands', ['id' => $parent->id]);
        $child->refresh();
        $this->assertNull($child->parent_id);
    }

    public function test_bulk_image_import_pipeline_and_standard_only_insert_fix(): void
    {
        [$admin] = $this->createUsers();
        Storage::fake('public');
        Queue::fake();

        $category = Category::create(['name' => 'Skincare']);
        $brand = Brand::create(['name' => 'Ordinaries', 'category_id' => $category->id]);

        // Index
        $this->actingAs($admin)
            ->get(route('admin.bulk-import.index'))
            ->assertOk()
            ->assertSee('Bulk Image OCR Import');

        // Upload 2 images
        $file1 = UploadedFile::fake()->image('serum.png', 200, 200);
        $file2 = UploadedFile::fake()->image('cream.png', 200, 200);

        $uploadResp = $this->actingAs($admin)
            ->post(route('admin.bulk-import.upload'), [
                'images' => [$file1, $file2],
            ]);

        $batch = BulkImportBatch::firstOrFail();
        $uploadResp->assertRedirect(route('admin.bulk-import.crop', $batch->id));
        $this->assertEquals(2, $batch->items()->count());

        // Crop page renders uploaded items
        $this->actingAs($admin)
            ->get(route('admin.bulk-import.crop', $batch))
            ->assertOk()
            ->assertSee('serum.png');

        // Auto crop all remaining
        $this->actingAs($admin)
            ->post(route('admin.bulk-import.crop.auto'), [
                'batch_id' => $batch->id,
            ])
            ->assertRedirect(route('admin.bulk-import.preview', $batch->id));

        Queue::assertPushed(ProcessBulkImageJob::class, 2);

        $items = $batch->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertEquals('cropped', $items[0]->status);
        $this->assertNotEmpty($items[0]->cropped_image_path);
        Storage::disk('public')->assertExists($items[0]->cropped_image_path);

        // Upload another item & test manual saveCrop endpoint
        $file3 = UploadedFile::fake()->image('toner.png', 120, 120);
        $this->actingAs($admin)
            ->post(route('admin.bulk-import.upload'), ['images' => [$file3]])
            ->assertRedirect();

        $batch2 = BulkImportBatch::where('id', '!=', $batch->id)->firstOrFail();
        $manualItem = $batch2->items()->firstOrFail();
        $rawPng = file_get_contents($file3->getRealPath());
        $dataUrl = 'data:image/png;base64,' . base64_encode($rawPng);

        $this->actingAs($admin)
            ->postJson(route('admin.bulk-import.crop.save'), [
                'item_id' => $manualItem->id,
                'crop_data' => $dataUrl,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $manualItem->refresh();
        $this->assertEquals('cropped', $manualItem->status);
        Storage::disk('public')->assertExists($manualItem->cropped_image_path);

        // Delete item endpoint decrements batch count
        $this->actingAs($admin)
            ->deleteJson(route('admin.bulk-import.items.destroy', $manualItem))
            ->assertOk()
            ->assertJson(['success' => true, 'remaining' => 0]);

        $this->assertDatabaseMissing('bulk_import_items', ['id' => $manualItem->id]);

        // Preview + progress endpoints
        $this->actingAs($admin)
            ->get(route('admin.bulk-import.preview', $batch))
            ->assertOk()
            ->assertSee('Batch Defaults');

        $this->actingAs($admin)
            ->getJson(route('admin.bulk-import.progress', $batch))
            ->assertOk()
            ->assertJsonStructure(['batch' => ['id', 'status', 'total_images'], 'items']);

        // Update item 1 as standard-only (express_price = null, standard_price = 12000)
        $this->actingAs($admin)
            ->patchJson(route('admin.bulk-import.items.update', $items[0]), [
                'parsed_name' => 'Standard Barrier Cream',
                'standard_price' => 12000,
                'express_price' => null,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'stock' => 15,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Update item 2 with both prices (express > standard -> shipping_type = 'both')
        $this->actingAs($admin)
            ->patchJson(route('admin.bulk-import.items.update', $items[1]), [
                'parsed_name' => 'Express Glow Serum',
                'standard_price' => 15000,
                'express_price' => 22000,
                'category_id' => $category->id,
                'brand_id' => $brand->id,
                'stock' => 8,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Insert all into live products table
        $this->actingAs($admin)
            ->post(route('admin.bulk-import.insert', $batch), [
                'default_category_id' => $category->id,
                'default_brand_id' => $brand->id,
                'default_stock' => 10,
            ])
            ->assertRedirect(route('admin.products.index'));

        $standardProduct = Product::where('name', 'Standard Barrier Cream')->firstOrFail();
        $this->assertEquals('standard_only', $standardProduct->shipping_type);
        $this->assertNull($standardProduct->express_price);
        $this->assertEquals(12000.0, (float) $standardProduct->standard_price);

        $bothProduct = Product::where('name', 'Express Glow Serum')->firstOrFail();
        $this->assertEquals('both', $bothProduct->shipping_type);
        $this->assertEquals(22000.0, (float) $bothProduct->express_price);
        $this->assertEquals(15000.0, (float) $bothProduct->standard_price);

        // Destroy batch
        $this->actingAs($admin)
            ->delete(route('admin.bulk-import.destroy', $batch2))
            ->assertRedirect(route('admin.bulk-import.index'));

        $this->assertDatabaseMissing('bulk_import_batches', ['id' => $batch2->id]);
    }

    public function test_csv_product_import_page_template_and_upload(): void
    {
        [$admin] = $this->createUsers();

        $cat = Category::create(['name' => 'Fragrance']);
        Brand::create(['name' => 'Lattafa', 'category_id' => $cat->id]);

        // Form renders taxonomy reference pills
        $this->actingAs($admin)
            ->get(route('admin.products.import'))
            ->assertOk()
            ->assertSee('Fragrance')
            ->assertSee('Lattafa')
            ->assertSee('Download CSV Template');

        // Template download returns CSV
        $templateResp = $this->actingAs($admin)
            ->get(route('admin.products.import.template'))
            ->assertOk();

        $csvContent = $templateResp->streamedContent();
        $this->assertStringContainsString('express_price', $csvContent);
        $this->assertStringContainsString('standard_price', $csvContent);

        // Process CSV upload
        $csvBody = implode("\n", [
            'name,description,express_price,standard_price,shipping_type,stock,category,brand',
            'Khamrah Eau De Parfum,Warm spicy vanilla scent,45000,38000,both,12,Fragrance,Lattafa',
            'Yara Rose Mist,Floral mist,25000,,express_only,20,Fragrance,Lattafa',
        ]);

        $csvFile = UploadedFile::fake()->createWithContent('catalog.csv', $csvBody);

        $this->actingAs($admin)
            ->post(route('admin.products.import.process'), [
                'file' => $csvFile,
            ])
            ->assertRedirect(route('admin.products.import'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'name' => 'Khamrah Eau De Parfum',
            'shipping_type' => 'both',
            'stock' => 12,
        ]);
        $this->assertDatabaseHas('products', [
            'name' => 'Yara Rose Mist',
            'shipping_type' => 'express_only',
            'stock' => 20,
        ]);
    }
}
