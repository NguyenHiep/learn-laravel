<?php

namespace Tests;

use App\Entities\User;
use App\Model\Categories;
use App\Support\HtmlContent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\DomCrawler\Crawler;

class MigrationTest extends TestCase
{
    use DatabaseTransactions;

    private function administrator(): User
    {
        return User::where('email', 'devqa.admin@example.test')->firstOrFail();
    }

    public function test_storefront_and_administrator_screens_render(): void
    {
        foreach (['/', '/san-pham', '/tin-tuc', '/lien-he', '/tim-kiem?q=ao'] as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }

        $this->actingAs($this->administrator(), 'user');
        foreach (['/manage', '/manage/products', '/manage/products/create', '/manage/products/1/edit',
            '/manage/categories', '/manage/categories/1/edit', '/manage/orders', '/manage/orders/1/edit',
            '/manage/roles', '/manage/roles/1/edit', '/manage/posts/posts', '/manage/posts/posts/create',
            '/manage/pages', '/manage/pages/create', '/manage/sliders/create',
            '/manage/settings/settings', '/manage/settings/theme-options', '/manage/filemanager?type=image'] as $url) {
            $this->assertSame(200, $this->get($url)->getStatusCode(), $url);
        }
    }

    public function test_administrator_login_uses_its_own_guard(): void
    {
        $this->post('/manage/login', [
            'email' => 'devqa.admin@example.test',
            'password' => 'DevQA-Laravel13!',
        ])->assertRedirect(route('manage.dashboard'));
        $this->assertAuthenticatedAs($this->administrator(), 'user');
        $this->assertGuest('web');
    }

    public function test_permission_middleware_denies_an_unprivileged_user(): void
    {
        $this->actingAs(User::where('id', '<>', 1)->firstOrFail(), 'user')
            ->get('/manage/products')->assertForbidden();
    }

    public function test_datatables_retains_its_response_contract(): void
    {
        $this->actingAs($this->administrator(), 'user')
            ->getJson('/manage/products?draw=1&start=0&length=10', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('draw', 1)
            ->assertJsonCount(10, 'data');
    }

    public function test_model_forms_preserve_old_input_and_method_spoofing(): void
    {
        $this->actingAs($this->administrator(), 'user');
        $response = $this->get('/manage/products/1/edit')->assertOk();
        $form = (new Crawler($response->getContent()))->filter('form[action$="/manage/products/1"]');
        $this->assertSame('PATCH', $form->filter('input[name="_method"]')->attr('value'));
        $this->assertCount(1, $form->filter('input[name="_token"]'));
        $this->assertSame('1', $form->filter('input[name="status"]:checked')->attr('value'));
        $this->assertSame('multipart/form-data', $form->filter('form')->first()->attr('enctype'));

        $response = $this->withSession(['_old_input' => ['status' => '2', 'name' => 'Unsaved title']])
            ->get('/manage/products/1/edit')->assertOk();
        $form = new Crawler($response->getContent());
        $this->assertSame('2', $form->filter('input[name="status"]:checked')->attr('value'));
        $this->assertCount(1, $form->filter('input[name="status"]:checked'));
        $this->assertSame('Unsaved title', $form->filter('input[name="name"]')->attr('value'));
    }

    public function test_role_form_restores_only_selected_permissions(): void
    {
        $response = $this->actingAs($this->administrator(), 'user')
            ->withSession(['_old_input' => ['permission' => ['1']]])
            ->get('/manage/roles/1/edit')->assertOk();
        $form = new Crawler($response->getContent());
        $this->assertCount(1, $form->filter('input[name="permission[]"]:checked'));
        $this->assertSame('1', $form->filter('input[name="permission[]"]:checked')->attr('value'));
    }

    public function test_category_upload_update_and_delete(): void
    {
        Storage::fake('public');
        $this->actingAs($this->administrator(), 'user');
        $data = ['name' => 'Migration QA category', 'parent_id' => 0, 'status' => 1, 'description' => 'QA'];
        $this->post('/manage/categories', $data + ['image' => UploadedFile::fake()->image('qa.png')])
            ->assertRedirect(route('manage.categories.index'));
        $category = Categories::where('name', $data['name'])->firstOrFail();
        Storage::disk('public')->assertExists($category->image);

        $data['name'] = 'Migration QA category updated';
        $this->patch('/manage/categories/'.$category->id, $data)
            ->assertRedirect(route('manage.categories.index'));
        $this->assertSame($data['name'], $category->refresh()->name);
        $this->deleteJson('/manage/categories/'.$category->id)->assertOk()->assertJsonPath('status', 'success');
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_guest_checkout_persists_order_and_sends_confirmation(): void
    {
        Mail::fake();
        $this->postJson('/checkout/addtocart', ['product_id' => 1, 'quantity' => 2])
            ->assertOk()->assertJsonPath('data.quantity', 2);
        $this->get('/gio-hang')->assertOk();
        $this->get(route('checkout.index'))->assertOk()->assertSee('Demo City');
        $this->postJson('/dat-hang', ['billing' => [
            'customer_email' => 'checkout@example.test', 'full_name' => 'Migration QA Buyer',
            'address' => '123 Demo Street', 'customer_phone' => '0000000000',
            'payment_method' => 1, 'notes' => 'Synthetic checkout test',
        ], 'different_address' => false])->assertOk()->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('orders', ['customer_id' => 0, 'note' => 'Synthetic checkout test']);
        $this->assertDatabaseHas('order_deliveries', ['buyer_email' => 'checkout@example.test']);
        $this->assertSame(0, DB::table('customers')->count());
        $this->get('/dat-hang-thanh-cong')->assertOk();
        $this->assertFalse(session()->has(config('define.SESSION_ITEMS_CART')));
    }

    public function test_invoice_is_a_real_inline_pdf(): void
    {
        $response = $this->actingAs($this->administrator(), 'user')
            ->get('/manage/orders/1/invoice/pdf')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('inline; filename="invoice_', $response->headers->get('Content-Disposition'));
    }

    public function test_role_form_permission_ids_are_accepted(): void
    {
        $this->actingAs($this->administrator(), 'user');
        $this->post('/manage/roles', ['name' => 'Migration QA role', 'permission' => ['1', '2']])
            ->assertRedirect(route('manage.roles.index'));
        $role = \Spatie\Permission\Models\Role::findByName('Migration QA role', 'user');
        $this->assertCount(2, $role->permissions);
        $this->patch('/manage/roles/'.$role->id, ['name' => 'Migration QA role', 'permission' => ['3']])
            ->assertRedirect(route('manage.roles.index'));
        $this->assertSame([3], $role->fresh()->permissions->pluck('id')->all());
    }

    public function test_filemanager_upload_generates_a_thumbnail(): void
    {
        Storage::fake('public');
        $response = $this->actingAs($this->administrator(), 'user')->post(
            '/manage/filemanager/upload?type=image&working_dir=/shares',
            ['upload' => [UploadedFile::fake()->image('migration-qa.png', 300, 300)]]
        )->assertOk();
        $this->assertStringNotContainsString('error', $response->getContent());
        Storage::disk('public')->assertExists('photos/shares/migration-qa.png');
        Storage::disk('public')->assertExists('photos/shares/thumbs/migration-qa.png');
    }

    public function test_html_content_round_trips_across_models_and_editor(): void
    {
        config()->set('html_content.encoded', true);
        $html = '<p title="A & B">Đẹp &amp; useful &#39;text&#39;</p>';
        $product = \App\Entities\Product::findOrFail(1);
        $product->description = $html;
        $product->short_description = null;
        $product->save();

        $this->assertSame(HtmlContent::encode($html), DB::table('products')->where('id', 1)->value('description'));
        $this->assertSame($html, \App\Model\Products::findOrFail(1)->description);
        $this->assertNull(\App\Model\Products::findOrFail(1)->short_description);
        $this->get('/san-pham/'.$product->slug)->assertOk()->assertSee($html, false);

        $editor = $this->actingAs($this->administrator(), 'user')
            ->get('/manage/products/1/edit')->assertOk();
        $this->assertSame($html, (new Crawler($editor->getContent()))->filter('textarea[name="description"]')->text());
    }

    public function test_legacy_content_remains_unchanged_before_sql_migration(): void
    {
        $original = '<p>Already &amp; encoded & "new" content</p>';
        DB::table('categories')->where('id', 1)->update(['description' => $original]);
        config()->set('html_content.encoded', false);
        $this->assertSame($original, Categories::findOrFail(1)->description);
        $category = Categories::findOrFail(1);
        $category->description = $original;
        $category->save();
        $this->assertSame($original, DB::table('categories')->where('id', 1)->value('description'));
    }

    public function test_product_review_query_decodes_content(): void
    {
        config()->set('html_content.encoded', true);
        $customer = \App\Entities\Customer::create([
            'first_name' => 'Review', 'last_name' => 'Tester', 'username' => 'html-review-tester',
            'email' => 'html-review@example.test', 'password' => bcrypt('temporary-test-password'),
            'phone' => '0000000000', 'gender' => 2, 'status' => 1,
        ]);
        $content = 'Size < 10 &amp; good';
        \App\Entities\ProductComment::create([
            'name' => 'Reviewer', 'content' => $content, 'rate' => 5, 'status' => 1,
            'ip_user' => '127.0.0.1', 'product_id' => 1, 'customer_id' => $customer->id,
        ]);
        $comments = app(\App\Repositories\ProductCommentRepository::class)->getCommentByProduct(1);
        $this->assertSame($content, $comments->first()->content);
    }
}
