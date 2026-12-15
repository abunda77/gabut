<?php

namespace Tests\Feature\Mobile;

use App\Models\Rekening;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class MobileRekeningWriteTest extends MobileTestCase
{
    public function test_user_can_create_rekening_with_images_on_mobile(): void
    {
        Storage::fake('public');

        $response = $this->mobileRequest($this->operator())
            ->post(route('mobile.rekening.store'), [
                ...$this->validPayload(),
                'nama_nasabah' => 'Siti Aminah',
                'images' => [
                    UploadedFile::fake()->image('a.jpg'),
                    UploadedFile::fake()->image('b.jpg'),
                ],
            ]);

        $rekening = Rekening::query()->where('nama_nasabah', 'Siti Aminah')->firstOrFail();

        $response->assertRedirect(route('mobile.rekening.show', $rekening));
        $this->assertCount(2, $rekening->images);

        foreach ($rekening->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_create_validates_valid_thru_format(): void
    {
        $operator = $this->operator();

        $this->mobileRequest($operator)
            ->post(route('mobile.rekening.store'), [
                ...$this->validPayload(),
                'valid_thru' => '13/2028',
            ])
            ->assertSessionHasErrors('valid_thru');

        $this->mobileRequest($operator)
            ->post(route('mobile.rekening.store'), Arr::except($this->validPayload(), ['bank']))
            ->assertSessionHasErrors('bank');
    }

    public function test_update_without_new_images_keeps_existing_images(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $rekening = Rekening::factory()->create(['nama_nasabah' => 'Lama']);
        $path = UploadedFile::fake()->image('a.jpg')->store('rekening', 'public');
        $rekening->images()->create(['path' => $path]);

        $this->mobileRequest($operator)
            ->put(route('mobile.rekening.update', $rekening), [
                ...$this->validPayload(),
                'nama_nasabah' => 'Baru',
            ])
            ->assertRedirect(route('mobile.rekening.show', $rekening));

        $rekening->refresh();

        $this->assertSame('Baru', $rekening->nama_nasabah);
        $this->assertCount(1, $rekening->images()->get());
        Storage::disk('public')->assertExists($path);
    }

    public function test_update_adds_new_images(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $rekening = Rekening::factory()->create();
        $path = UploadedFile::fake()->image('a.jpg')->store('rekening', 'public');
        $rekening->images()->create(['path' => $path]);

        $this->mobileRequest($operator)
            ->put(route('mobile.rekening.update', $rekening), [
                ...$this->validPayload(),
                'images' => [UploadedFile::fake()->image('b.jpg')],
            ])
            ->assertRedirect(route('mobile.rekening.show', $rekening));

        $this->assertCount(2, $rekening->images()->get());
        Storage::disk('public')->assertExists($path);
    }

    public function test_delete_image_removes_file_and_row(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $rekening = Rekening::factory()->create();
        $path = UploadedFile::fake()->image('a.jpg')->store('rekening', 'public');
        $image = $rekening->images()->create(['path' => $path]);

        $this->mobileRequest($operator)
            ->delete(route('mobile.rekening.images.destroy', [$rekening, $image]))
            ->assertRedirect();

        $this->assertDatabaseMissing('rekening_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_delete_rekening_removes_files_and_row(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $rekening = Rekening::factory()->create();
        $path = UploadedFile::fake()->image('a.jpg')->store('rekening', 'public');
        $image = $rekening->images()->create(['path' => $path]);

        $this->mobileRequest($operator)
            ->delete(route('mobile.rekening.destroy', $rekening))
            ->assertRedirect(route('rekening.index'));

        $this->assertDatabaseMissing('rekenings', ['id' => $rekening->id]);
        $this->assertDatabaseMissing('rekening_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_oversized_image_is_rejected(): void
    {
        Storage::fake('public');

        $this->mobileRequest($this->operator())
            ->post(route('mobile.rekening.store'), [
                ...$this->validPayload(),
                'images' => [UploadedFile::fake()->image('big.jpg')->size(6000)],
            ])
            ->assertSessionHasErrors('images.0');
    }

    public function test_mobile_create_form_is_displayed(): void
    {
        $this->mobileRequest($this->operator())
            ->get(route('mobile.rekening.create'))
            ->assertOk()
            ->assertSee('data-view="mobile"', false)
            ->assertSee('Tambah rekening')
            ->assertSee('name="images[]"', false);
    }

    public function test_mobile_edit_form_is_displayed_with_stored_images(): void
    {
        Storage::fake('public');
        $operator = $this->operator();
        $rekening = Rekening::factory()->create(['nama_nasabah' => 'Budi Santoso']);
        $path = UploadedFile::fake()->image('a.jpg')->store('rekening', 'public');
        $rekening->images()->create(['path' => $path]);

        $this->mobileRequest($operator)
            ->get(route('mobile.rekening.edit', $rekening))
            ->assertOk()
            ->assertSee('Ubah Budi Santoso')
            ->assertSee('hapus rekening')
            ->assertSee('hapus gambar');
    }

    public function test_user_without_permission_cannot_store_rekening(): void
    {
        $this->mobileRequest(User::factory()->create())
            ->post(route('mobile.rekening.store'), $this->validPayload())
            ->assertForbidden();
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'jenis_rekening' => Rekening::JENIS_PT,
            'bank' => 'BCA',
            'nama_nasabah' => 'Siti Aminah',
            'nomor_rekening' => '1234567890',
            'valid_thru' => '12/28',
        ];
    }

    private function mobileRequest(User $user): static
    {
        return $this->withHeader('User-Agent', self::IPHONE)->actingAs($user);
    }
}
