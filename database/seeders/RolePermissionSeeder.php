<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Permission::firstOrCreate(['name' => 'melihat-user']);
        Permission::firstOrCreate(['name' => 'update-user']);
        Permission::firstOrCreate(['name' => 'delete-user']);
        Permission::firstOrCreate(['name' => 'input-user']);

        Permission::firstOrCreate(['name' => 'melihat-barang-master']);
        Permission::firstOrCreate(['name' => 'update-barang-master']);
        Permission::firstOrCreate(['name' => 'delete-barang-master']);
        Permission::firstOrCreate(['name' => 'input-barang-master']);

        Permission::firstOrCreate(['name' => 'melihat-barang-masuk']);
        Permission::firstOrCreate(['name' => 'update-barang-masuk']);
        Permission::firstOrCreate(['name' => 'delete-barang-masuk']);
        Permission::firstOrCreate(['name' => 'input-barang-masuk']);

        Permission::firstOrCreate(['name' => 'melihat-barang-keluar']);
        Permission::firstOrCreate(['name' => 'update-barang-keluar']);
        Permission::firstOrCreate(['name' => 'delete-barang-keluar']);
        Permission::firstOrCreate(['name' => 'input-barang-keluar']);

        Permission::firstOrCreate(['name' => 'melihat-stok-opname']);
        Permission::firstOrCreate(['name' => 'update-stok-opname']);
        Permission::firstOrCreate(['name' => 'delete-stok-opname']);
        Permission::firstOrCreate(['name' => 'input-stok-opname']);

        Permission::firstOrCreate(['name' => 'melihat-approval-request']);
        Permission::firstOrCreate(['name' => 'update-approval-request']);

        Permission::firstOrCreate(['name' => 'melihat-production-request']);
        Permission::firstOrCreate(['name' => 'input-production-request']);
        Permission::firstOrCreate(['name' => 'delete-production-request']);

        Permission::firstOrCreate(['name' => 'cetak-pdf']);

        Role::firstOrCreate(['name' =>'admin']);
        Role::firstOrCreate(['name' =>'guest']);
        Role::firstOrCreate(['name'=>'manager']);
        Role::firstOrCreate(['name'=>'production']);

        $roleAdmin = Role::findByName('admin','web');
        $roleGuest = Role::findByName('guest','web');
        $roleManager = Role::findByName('manager','web');
        $roleProduction = Role::findByName('production','web');

        $roleAdmin->givePermissionTo('melihat-user');
        $roleAdmin->givePermissionTo('update-user');
        $roleAdmin->givePermissionTo('delete-user');
        $roleAdmin->givePermissionTo('input-user');

        $roleAdmin->givePermissionTo('melihat-barang-masuk');
        $roleAdmin->givePermissionTo('update-barang-masuk');
        $roleAdmin->givePermissionTo('delete-barang-masuk');
        $roleAdmin->givePermissionTo('input-barang-masuk');

        $roleAdmin->givePermissionTo('melihat-barang-master');
        $roleAdmin->givePermissionTo('update-barang-master');
        $roleAdmin->givePermissionTo('delete-barang-master');
        $roleAdmin->givePermissionTo('input-barang-master');

        $roleAdmin->givePermissionTo('melihat-barang-keluar');
        $roleAdmin->givePermissionTo('delete-barang-keluar');
        $roleAdmin->givePermissionTo('input-barang-keluar');

        $roleAdmin->givePermissionTo('melihat-stok-opname');
        $roleAdmin->givePermissionTo('delete-stok-opname');
        $roleAdmin->givePermissionTo('input-stok-opname');

        $roleAdmin->givePermissionTo('melihat-approval-request');

        $roleAdmin->givePermissionTo('melihat-production-request');
        $roleAdmin->givePermissionTo('cetak-pdf');


        $roleGuest->givePermissionTo('melihat-barang-master');
        $roleGuest->givePermissionTo('melihat-barang-masuk');
        $roleGuest->givePermissionTo('melihat-barang-keluar');
        $roleGuest->givePermissionTo('melihat-stok-opname');
        $roleGuest->givePermissionTo('cetak-pdf');


        $roleManager->givePermissionTo('melihat-user');
        $roleManager->givePermissionTo('melihat-barang-master');
        $roleManager->givePermissionTo('melihat-barang-masuk');
        $roleManager->givePermissionTo('melihat-barang-keluar');
        $roleManager->givePermissionTo('melihat-stok-opname');
        $roleManager->givePermissionTo('melihat-approval-request');
        $roleManager->givePermissionTo('update-approval-request');
        $roleManager->givePermissionTo('melihat-production-request');
        $roleManager->givePermissionTo('cetak-pdf');

        $roleProduction->givePermissionTo('input-production-request');
        $roleProduction->givePermissionTo('melihat-production-request');
        $roleProduction->givePermissionTo('delete-production-request');
        
    }
}
