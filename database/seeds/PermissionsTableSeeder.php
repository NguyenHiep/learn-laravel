<?php

namespace Database\Seeders;

use App\Entities\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(string $adminEmail = 'admin@gmail.com')
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Insert data
        $permissions = [
            'category-list',
            'category-create',
            'category-edit',
            'category-delete',
            'product-list',
            'product-create',
            'product-edit',
            'product-delete',
            'order-list',
            'order-create',
            'order-edit',
            'order-delete',
            'post-list',
            'post-create',
            'post-edit',
            'post-delete',
            'post-category-list',
            'post-category-create',
            'post-category-edit',
            'post-category-delete',
            'post-tag-list',
            'post-tag-create',
            'post-tag-edit',
            'post-tag-delete',
            'media-list',
            'media-create',
            'media-edit',
            'media-delete',
            'slider-list',
            'slider-create',
            'slider-edit',
            'slider-delete',
            'page-list',
            'page-create',
            'page-edit',
            'page-delete',
            'comment-list',
            'comment-create',
            'comment-edit',
            'comment-delete',
            'customer-list',
            'customer-create',
            'customer-edit',
            'customer-delete',
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',
            'email-list',
            'email-create',
            'email-edit',
            'email-delete',
            'setting-list',
            'setting-create',
            'setting-edit',
            'setting-delete',
            'dashboard-list',
            'product-comment-list',
            'product-comment-create',
            'product-comment-edit',
            'product-comment-delete',
        ];

        // Update role for user
        foreach ($permissions as $permission) {
            Permission::updateOrCreate([
                'guard_name' => 'user',
                'name'       => $permission
            ]);
        }

        //Assign role to admins
        $roleAdmin = Role::updateOrCreate([
            'guard_name' => 'user',
            'name'       => 'Supper Admin'
        ]);
        $roleAdmin->givePermissionTo(Permission::where('guard_name', 'user')->get());

        $user = User::where('email', $adminEmail)->firstOrFail();
        $user->assignRole($roleAdmin);

    }
}
