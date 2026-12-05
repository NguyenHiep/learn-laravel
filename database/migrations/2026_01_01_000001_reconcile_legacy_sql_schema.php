<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('website_info', 'params')) {
            Schema::table('website_info', function (Blueprint $table) {
                $table->json('params')->nullable();
            });
        }

        if (!Schema::hasColumn('orders', 'customer_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->default(0);
            });
        }

        foreach (['locations', 'provinces'] as $name) {
            if (!Schema::hasTable($name)) {
                Schema::create($name, function (Blueprint $table) use ($name) {
                    $table->increments('id');
                    $table->string('slug', 191)->unique();
                    $table->boolean('is_active');
                    $table->decimal('price', 11, 2)->default(0);
                    $table->string('code', 191)->nullable();
                    $table->decimal('loc_lat', 9, 6)->nullable();
                    $table->decimal('loc_long', 9, 6)->nullable();
                    $table->boolean('delivery')->default(false);
                    $table->boolean('price_contact')->default(false);
                    if ($name === 'locations') {
                        $table->string('country')->nullable();
                    } else {
                        $table->unsignedInteger('location_id');
                    }
                    $table->timestamps();
                    $table->softDeletes();
                });
            }
        }

        foreach (['location', 'province'] as $entity) {
            if (!Schema::hasTable($entity.'_translations')) {
                Schema::create($entity.'_translations', function (Blueprint $table) use ($entity) {
                    $table->increments('id');
                    $table->unsignedInteger($entity.'_id');
                    $table->string('locale', 191);
                    $table->string('name', 191);
                    $table->text('body');
                    $table->softDeletes();
                    $table->unique([$entity.'_id', 'locale']);
                    $table->foreign($entity.'_id')->references('id')->on($entity.'s')->cascadeOnDelete();
                });
            }
        }

        DB::table('website_info')->whereNull('params')->update(['params' => json_encode([
            'enable_social' => 1, 'enable_copyright' => 1, 'enable_subscribe' => 1,
            'limit_number_post' => 12, 'enable_home_slider' => 1, 'enable_login_google' => 1,
            'enable_post_related' => 1, 'enable_checkout_cart' => 1, 'enable_login_facebook' => 1,
            'enable_product_viewed' => 1, 'enable_show_logo_site' => 1, 'limit_number_category' => 20,
            'enable_product_comment' => 1, 'enable_product_related' => 1,
            'enable_home_category_one' => 1, 'enable_home_category_two' => 1,
            'enable_home_category_three' => 1, 'enable_home_category_four' => 1,
            'limit_number_post_comment' => 5, 'enable_home_product_related' => 1,
            'enable_home_product_trending' => 1, 'limit_number_product_comment' => 5,
            'enable_category_filter_attribute' => 1,
        ], JSON_THROW_ON_ERROR)]);
    }

    public function down(): void
    {
        throw new LogicException('Legacy schema reconciliation cannot be rolled back safely. Restore a database backup instead.');
    }
};
