<?php

namespace Tests\Feature;

use App\Models\Master\KabKota;
use App\Models\Master\Provinsi;
use App\Models\Pelanggan\Pelanggan;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelangganOptionalFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_does_not_require_email_or_location(): void
    {
        $this->actingAs($this->makeKasir());

        $this->get(route('pelanggans.create'))
            ->assertOk()
            ->assertSee('Pilih provinsi', false)
            ->assertSee('Pilih kabupaten/kota', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="alamat"', false)
            ->assertSee('Alamat');

        $html = $this->get(route('pelanggans.create'))->getContent();

        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="email"[^>]*required/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<textarea[^>]*name="alamat"[^>]*required/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*name="provinsi_id"[^>]*required/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*name="kab_kota_id"[^>]*required/i', $html);
    }

    public function test_pelanggan_can_be_created_without_email_or_location(): void
    {
        $this->actingAs($this->makeKasir());

        $this->post(route('pelanggans.store'), [
            'name' => 'Pak Subhan',
            'no_telp' => '081227888999',
            'email' => '',
            'alamat' => '',
            'provinsi_id' => '',
            'kab_kota_id' => '',
        ])->assertRedirect(route('pelanggans.index'));

        $pelanggan = Pelanggan::query()->where('name', 'Pak Subhan')->first();

        $this->assertNotNull($pelanggan);
        $this->assertNull($pelanggan->email);
        $this->assertNull($pelanggan->alamat);
        $this->assertNull($pelanggan->kab_kota_id);

        $this->get(route('pelanggans.show', $pelanggan))
            ->assertOk()
            ->assertSee('-');

        $this->get(route('pelanggans.edit', $pelanggan))
            ->assertOk()
            ->assertSee('Pilih provinsi', false);

        $this->getJson(route('pelanggans.indexTable'), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()
            ->assertJsonFragment(['name' => 'Pak Subhan']);
    }

    public function test_pelanggan_can_be_created_with_free_text_address(): void
    {
        $this->actingAs($this->makeKasir());

        $this->post(route('pelanggans.store'), [
            'name' => 'Pak Subhan',
            'no_telp' => '081227888999',
            'alamat' => "Jl. Merdeka No. 12\nDekat pasar",
        ])->assertRedirect(route('pelanggans.index'));

        $pelanggan = Pelanggan::query()->where('name', 'Pak Subhan')->first();

        $this->assertNotNull($pelanggan);
        $this->assertSame("Jl. Merdeka No. 12\nDekat pasar", $pelanggan->alamat);

        $this->get(route('pelanggans.show', $pelanggan))
            ->assertOk()
            ->assertSee('Jl. Merdeka No. 12')
            ->assertSee('Dekat pasar');

        $this->get(route('pelanggans.edit', $pelanggan))
            ->assertOk()
            ->assertSee('Jl. Merdeka No. 12');
    }

    public function test_invalid_email_is_still_rejected_when_filled(): void
    {
        $this->actingAs($this->makeKasir());

        $this->from(route('pelanggans.create'))
            ->post(route('pelanggans.store'), [
                'name' => 'Pak Subhan',
                'no_telp' => '081227888999',
                'email' => 'bukan-email',
            ])
            ->assertRedirect(route('pelanggans.create'))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, Pelanggan::query()->count());
    }

    public function test_existing_location_can_be_cleared_on_update(): void
    {
        $user = $this->makeKasir();
        $this->actingAs($user);

        $provinsi = Provinsi::create(['name' => 'Jawa Barat']);
        $kabKota = KabKota::create([
            'provinsi_id' => $provinsi->id,
            'name' => 'Kabupaten Sukabumi',
        ]);

        $pelanggan = Pelanggan::create([
            'name' => 'Pak Subhan',
            'no_telp' => '081227888999',
            'email' => 'subhan@example.com',
            'kab_kota_id' => $kabKota->id,
        ]);

        $this->put(route('pelanggans.update', $pelanggan), [
            'name' => 'Pak Subhan',
            'no_telp' => '081227888999',
            'email' => '',
            'alamat' => '',
            'kab_kota_id' => '',
        ])->assertRedirect(route('pelanggans.index'));

        $pelanggan->refresh();

        $this->assertNull($pelanggan->email);
        $this->assertNull($pelanggan->alamat);
        $this->assertNull($pelanggan->kab_kota_id);

        $this->get(route('pelanggans.edit', $pelanggan))->assertOk();
        $this->get(route('pelanggans.show', $pelanggan))->assertOk();
    }

    private function makeKasir(): User
    {
        $user = User::factory()->create();
        $role = Role::create(['name' => 'kasir']);

        foreach (['view-pelanggans', 'create-pelanggans', 'show-pelanggans', 'edit-pelanggans'] as $permissionName) {
            $permission = Permission::create(['name' => $permissionName]);
            $role->permissions()->attach($permission->id);
        }

        $user->roles()->attach($role->id);

        return $user;
    }
}
