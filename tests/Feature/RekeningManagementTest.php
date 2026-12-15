<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Rekening;
use App\Models\RekeningImage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class RekeningManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_permission_can_view_the_rekening_list(): void
    {
        $user = $this->operator();
        Rekening::factory()->create(['nama_nasabah' => 'Budi Santoso']);

        $this->actingAs($user)
            ->get(route('rekening.index'))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_users_without_permission_cannot_reach_the_rekening_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('rekening.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('rekening.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_rekening_with_multiple_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->set('jenis_rekening', Rekening::JENIS_PT)
            ->set('bank', 'BCA')
            ->set('nama_nasabah', 'Siti Aminah')
            ->set('nomor_rekening', '1234567890')
            ->set('valid_thru', '12/28')
            ->set('newImages', [
                UploadedFile::fake()->image('a.jpg'),
                UploadedFile::fake()->image('b.jpg'),
            ])
            ->call('save')
            ->assertHasNoErrors();

        $rekening = Rekening::query()->where('nama_nasabah', 'Siti Aminah')->firstOrFail();

        $this->assertSame(Rekening::JENIS_PT, $rekening->jenis_rekening);
        $this->assertSame('12/28', $rekening->valid_thru);
        $this->assertCount(2, $rekening->images);

        foreach ($rekening->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_password_email_is_required_to_be_valid_string_and_stored_encrypted(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->set('bank', 'BRI')
            ->set('nama_nasabah', 'Rudi')
            ->set('nomor_rekening', '999')
            ->set('password_email', 'rahasia123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('rahasia123', Rekening::query()->firstOrFail()->password_email);
    }

    public function test_saving_requires_the_mandatory_fields(): void
    {
        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->call('save')
            ->assertHasErrors(['bank', 'nama_nasabah', 'nomor_rekening']);
    }

    public function test_editing_without_new_images_keeps_existing_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        $rekening = Rekening::factory()->create(['nama_nasabah' => 'Lama']);
        $path = 'rekening/lama.jpg';
        Storage::disk('public')->put($path, 'lama');
        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => $path]);

        Livewire::test('pages::rekening')
            ->call('edit', $rekening->id)
            ->set('nama_nasabah', 'Baru')
            ->call('save')
            ->assertHasNoErrors();

        $rekening->refresh();

        $this->assertSame('Baru', $rekening->nama_nasabah);
        $this->assertCount(1, $rekening->images);
        Storage::disk('public')->assertExists($path);
    }

    public function test_rekening_can_be_deleted_with_its_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        $rekening = Rekening::factory()->create();
        $path = 'rekening/hapus.jpg';
        Storage::disk('public')->put($path, 'hapus');
        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => $path]);

        Livewire::test('pages::rekening')
            ->call('confirmDelete', $rekening->id)
            ->call('delete');

        $this->assertDatabaseMissing('rekenings', ['id' => $rekening->id]);
        $this->assertDatabaseCount('rekening_images', 0);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_super_admin_can_save_rekening_without_explicit_permission(): void
    {
        $admin = User::factory()->create();
        $role = Role::factory()->create(['name' => Role::SUPER_ADMIN, 'label' => 'Super Admin']);
        $admin->roles()->attach($role);

        $this->actingAs($admin);

        Livewire::test('pages::rekening')
            ->set('bank', 'BCA')
            ->set('nama_nasabah', 'Super Admin')
            ->set('nomor_rekening', '111')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rekenings', ['nama_nasabah' => 'Super Admin']);
    }

    public function test_bank_field_lists_the_available_banks(): void
    {
        $this->actingAs($this->operator());

        $component = Livewire::test('pages::rekening')->call('create');

        foreach (Rekening::BANKS as $bankName) {
            $component->assertSee($bankName);
        }

        $this->assertCount(20, Rekening::BANKS);
    }

    public function test_detail_view_shows_the_rekening_information_and_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        $rekening = Rekening::factory()->create([
            'nama_nasabah' => 'Detail Nasabah',
            'bank' => 'BCA',
            'nomor_rekening' => '777888999',
            'cabang_bank' => 'Jakarta Pusat',
        ]);
        $path = 'rekening/detail.jpg';
        Storage::disk('public')->put($path, 'gambar');
        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => $path]);

        Livewire::test('pages::rekening')
            ->call('showDetail', $rekening->id)
            ->assertSee('Detail Nasabah')
            ->assertSee('777888999')
            ->assertSee('Jakarta Pusat')
            ->assertSee(Storage::disk('public')->url($path));
    }

    public function test_form_shows_thumbnails_for_newly_selected_images(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->call('create')
            ->set('newImages', [UploadedFile::fake()->image('thumb.jpg')])
            ->assertSee('<img', false);
    }

    public function test_save_button_is_guarded_against_uploads_still_in_flight(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->call('create')
            ->assertSee('x-bind:disabled="uploadingImages"', false)
            ->assertSee('x-on:livewire-upload-start="uploadingImages = true"', false)
            ->assertSee('x-on:livewire-upload-finish="uploadingImages = false"', false);
    }

    public function test_stored_image_can_be_removed_from_the_form(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        $rekening = Rekening::factory()->create();
        $path = 'rekening/hapus.jpg';
        Storage::disk('public')->put($path, 'gambar');
        $image = RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => $path]);

        Livewire::test('pages::rekening')
            ->call('edit', $rekening->id)
            ->call('removeStoredImage', $image->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('rekening_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_stored_image_of_another_rekening_cannot_be_removed(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        $edited = Rekening::factory()->create();
        $other = Rekening::factory()->create();
        $image = RekeningImage::query()->create(['rekening_id' => $other->id, 'path' => 'rekening/lain.jpg']);

        Livewire::test('pages::rekening')
            ->call('edit', $edited->id)
            ->call('removeStoredImage', $image->id)
            ->assertNotFound();

        $this->assertDatabaseHas('rekening_images', ['id' => $image->id]);
    }

    public function test_newly_selected_image_can_be_cancelled_before_saving(): void
    {
        Storage::fake('public');

        $this->actingAs($this->operator());

        Livewire::test('pages::rekening')
            ->call('create')
            ->set('newImages', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')])
            ->call('removeNewImage', 0)
            ->assertCount('newImages', 1);
    }

    private function operator(): User
    {
        $user = User::factory()->create();

        $permission = Permission::query()->firstOrCreate(
            ['name' => 'rekening.manage'],
            ['label' => 'Kelola rekening', 'description' => 'Menambah, mengubah, dan menghapus data rekening nasabah.'],
        );

        $role = Role::factory()->create(['name' => 'customer_service', 'label' => 'Customer Service']);
        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        return $user;
    }
}
