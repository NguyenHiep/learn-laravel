<?php

namespace Database\Seeders;

use App\Entities\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;

class DevQaSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new LogicException('DevQaSeeder anonymizes data and must never run in production.');
        }

        DB::transaction(function () {
            foreach (DB::table('users')->get() as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'username' => 'anonymous-'.$user->id,
                    'email' => 'anonymous-'.$user->id.'@example.test',
                    'password' => Hash::make(Str::password(40)),
                    'remember_token' => null,
                    'avatar' => null,
                    'status' => 2,
                    'level' => 3,
                ]);
            }

            User::withTrashed()->updateOrCreate(['id' => 1], [
                'username' => 'devqa-admin',
                'email' => 'devqa.admin@example.test',
                'password' => Hash::make('DevQA-Laravel13!'),
                'status' => 1,
                'level' => 1,
                'deleted_at' => null,
            ]);

            foreach (['customers', 'password_resets', 'sessions', 'jobs', 'failed_jobs',
                'cache', 'oauth_auth_codes', 'oauth_access_tokens',
                'oauth_refresh_tokens', 'oauth_clients', 'oauth_device_codes',
                'model_has_roles', 'model_has_permissions', 'order_products', 'order_deliveries', 'orders',
                'product_comments', 'contacts', 'subscribes'] as $table) {
                DB::table($table)->delete();
            }

            foreach (DB::table('comments')->get() as $comment) {
                DB::table('comments')->where('id', $comment->id)->update([
                    'name' => 'Demo reader '.$comment->id,
                    'email' => 'reader-'.$comment->id.'@example.test',
                    'url' => null,
                    'ip_user' => '127.0.0.1',
                ]);
            }

            DB::table('website_info')->update([
                'company_name' => 'Learn Laravel Demo',
                'company_zip' => '000000',
                'company_address' => '123 Demo Street, Demo City',
                'company_tel' => '0000000000',
                'company_fax' => null,
                'company_lat' => null,
                'company_lng' => null,
                'company_copyright' => 'Learn Laravel - local development only',
                'company_email' => 'shop@example.test',
                'email1' => 'shop@example.test',
                'email1_name' => 'Learn Laravel Demo',
                'mail_smtp_host' => null,
                'mail_smtp_port' => null,
                'mail_smtp_user' => null,
                'mail_smtp_pass' => null,
                'company_facebook' => null,
                'company_googleplus' => null,
                'company_twitter' => null,
                'company_vk' => null,
                'company_instagram' => null,
                'company_logo' => 'fixtures/logo.svg',
            ]);

            foreach (['products' => 'pictures', 'categories' => 'image',
                'posts_category' => 'image'] as $table => $column) {
                DB::table($table)->update([$column => 'fixtures/product.svg']);
            }
            DB::table('posts_medias_ids')->delete();
            DB::table('posts_medias_info')->delete();
            DB::table('posts_medias')->delete();
            DB::table('posts_medias')->insert([
                'id' => 1, 'name' => 'fixtures/product.svg', 'types' => 'image',
                'user_id' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('posts_medias_info')->insert([
                'id' => 1, 'extension' => 'svg', 'width' => '640', 'height' => '640',
                'title' => 'Development placeholder', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('posts')->update(['posts_medias_id' => 1]);
            DB::table('pages')->update(['page_medias_id' => 1]);
            DB::table('products')->update(['galary_img' => json_encode(['fixtures/product.svg'])]);
            DB::table('sliders')->update(['slider_img' => 'fixtures/banner.svg', 'slider_url' => '/san-pham']);

            // Retain catalog/editorial content, replacing embedded contacts and remote media.
            foreach (['products' => ['description', 'short_description'],
                'posts' => ['post_full', 'post_intro'],
                'pages' => ['page_full'],
                'comments' => ['content'],
                'website_info' => ['about_privacy', 'about_terms']] as $table => $columns) {
                foreach (DB::table($table)->get() as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        if ($row->$column === null) {
                            continue;
                        }
                        $value = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', 'contact@example.test', $row->$column);
                        $value = preg_replace('/(?<!\d)(?:\+?84|0)[\d .()-]{8,15}(?!\d)/', '0000000000', $value);
                        $value = preg_replace('/(<img\b[^>]*\bsrc=["\'])[^"\']+(["\'])/i', '$1/storage/fixtures/product.svg$2', $value);
                        $values[$column] = $value;
                    }
                    if ($values) {
                        DB::table($table)->where('id', $row->id)->update($values);
                    }
                }
            }

            // Keep real geography (database/sql/geography_vn_v1.sql) intact; only seed a stub on empty tables.
            if (!DB::table('locations')->exists()) {
                DB::table('locations')->updateOrInsert(['id' => 1], [
                    'slug' => 'demo-city', 'code' => '1', 'is_active' => 1, 'delivery' => 1,
                    'country' => 'VN', 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('provinces')->updateOrInsert(['id' => 1], [
                    'slug' => 'demo-district', 'code' => '1', 'location_id' => 1,
                    'is_active' => 1, 'delivery' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach (['vi', 'en'] as $locale) {
                    DB::table('location_translations')->updateOrInsert(['location_id' => 1, 'locale' => $locale], [
                        'name' => 'Demo City', 'body' => 'Synthetic development location',
                    ]);
                    DB::table('province_translations')->updateOrInsert(['province_id' => 1, 'locale' => $locale], [
                        'name' => 'Demo District', 'body' => 'Synthetic development district',
                    ]);
                }
            }

            $product = DB::table('products')->where('status', 1)->whereNull('deleted_at')->first();
            if (!$product) {
                throw new LogicException('Import the catalog SQL before running DevQaSeeder.');
            }
            $price = $product->sale_price > 0 ? $product->sale_price : $product->price;
            DB::table('orders')->insert([
                'id' => 1, 'ordered_at' => now(), 'delivered_at' => now(),
                'sub_total' => $price, 'total' => $price, 'tax_rate' => 0,
                'status' => 4, 'payment_id' => 1, 'customer_id' => 0,
                'note' => 'Synthetic QA invoice - do not fulfill',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('order_products')->insert([
                'order_id' => 1, 'product_id' => $product->id, 'name' => $product->name,
                'sku' => $product->sku, 'price' => $product->price, 'sale_price' => $product->sale_price,
                'quantity' => 1, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('order_deliveries')->insert([
                'order_id' => 1, 'buyer_name' => 'Demo Buyer', 'buyer_email' => 'buyer@example.test',
                'buyer_phone_1' => '0000000000', 'buyer_address' => '123 Demo Street',
                'delivery_type' => 1, 'receiver_name' => 'Demo Buyer',
                'receiver_email' => 'buyer@example.test', 'receiver_phone_1' => '0000000000',
                'receiver_address_1' => '123 Demo Street', 'receiver_address_type' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $this->callWith(PermissionsTableSeeder::class, ['adminEmail' => 'devqa.admin@example.test']);
        });
    }
}
