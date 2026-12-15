<?php

namespace Tests\Feature;

use App\Models\Rekening;
use App\Models\RekeningImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RekeningModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekening_encrypts_password_email(): void
    {
        $rekening = Rekening::factory()->create([
            'password_email' => 'rahasia123',
        ]);

        $stored = DB::table('rekenings')->where('id', $rekening->id)->value('password_email');

        $this->assertSame('rahasia123', $rekening->fresh()->password_email);
        $this->assertNotSame('rahasia123', $stored);
    }

    public function test_rekening_has_many_images(): void
    {
        $rekening = Rekening::factory()->create();

        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => 'rekening/a.jpg']);
        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => 'rekening/b.jpg']);

        $this->assertCount(2, $rekening->images()->get());
    }

    public function test_deleting_rekening_cascades_its_images_rows(): void
    {
        $rekening = Rekening::factory()->create();

        RekeningImage::query()->create(['rekening_id' => $rekening->id, 'path' => 'rekening/a.jpg']);

        $rekening->delete();

        $this->assertDatabaseCount('rekening_images', 0);
    }
}
