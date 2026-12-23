<?php

namespace Tests\Feature;

use App\Models\Pelanggan\Pelanggan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class PelangganExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_super_admin_can_download_customers_with_leading_zero(): void
    {
        $owner = $this->makeUser('owner', ['view-pelanggans', 'download-pelanggans']);
        $superAdmin = $this->makeUser('super-admin', ['view-pelanggans', 'download-pelanggans']);

        Pelanggan::create([
            'name' => 'Budi Santoso',
            'no_telp' => '08198765432',
            'email' => 'budi@example.com',
            'alamat' => 'Slawi',
            'created_by' => $owner->id,
        ]);

        foreach ([$owner, $superAdmin] as $user) {
            $response = $this->actingAs($user)->get(route('pelanggans.export'));

            $response->assertOk();
            $response->assertDownload();

            $path = $response->getFile()->getPathname();
            $sheet = IOFactory::load($path)->getActiveSheet();
            $phoneCell = $sheet->getCell('B2');

            $this->assertSame('08198765432', $phoneCell->getValue());
            $this->assertSame(DataType::TYPE_STRING, $phoneCell->getDataType());
            $this->assertSame('Budi Santoso', $sheet->getCell('A2')->getValue());
        }
    }

    public function test_kasir_and_admin_cannot_download_customers(): void
    {
        $kasir = $this->makeUser('kasir', ['view-pelanggans']);
        $admin = $this->makeUser('admin', ['view-pelanggans']);

        $this->actingAs($kasir)
            ->get(route('pelanggans.index'))
            ->assertOk()
            ->assertDontSee('Download Excel');

        $this->actingAs($kasir)
            ->get(route('pelanggans.export'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('pelanggans.export'))
            ->assertForbidden();
    }

    public function test_owner_sees_download_button(): void
    {
        $owner = $this->makeUser('owner', ['view-pelanggans', 'download-pelanggans']);

        $this->actingAs($owner)
            ->get(route('pelanggans.index'))
            ->assertOk()
            ->assertSee('Download Excel');
    }

    /**
     * @param  list<string>  $permissions
     */
    private function makeUser(string $roleName, array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => $roleName]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::query()->firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }

        $user->roles()->attach($role->id);

        return $user;
    }
}
