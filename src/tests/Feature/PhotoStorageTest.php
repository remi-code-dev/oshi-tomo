<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Prefecture;
use App\Models\Recruitment;
use App\Models\User;
use App\Models\Work;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PrefectureSeeder;
use Database\Seeders\WorkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 写真の位置情報などを消して保存するテスト（Issue #59）
 */
class PhotoStorageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, PrefectureSeeder::class, WorkSeeder::class]);
        Storage::fake('public'); // 本物の storage には保存しない
    }

    /**
     * 募集の作成・更新で送る正しい入力
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'コラボカフェに一緒に行きませんか',
            'work_id' => Work::first()->id,
            'oshi_character' => 'ゾロ',
            'allow_same_oshi' => '1',
            'category_id' => Category::first()->id,
            'candidate_dates' => [now()->addDays(3)->format('Y-m-d\TH:i')],
            'prefecture_id' => Prefecture::first()->id,
            'capacity' => 2,
            'description' => '一緒に楽しめる方を探しています',
        ], $overrides);
    }

    /**
     * スマホの写真のように、EXIF（向き・位置情報）が入った JPEG を作る
     * 横 40・縦 20 で、左半分が赤、右半分が青
     */
    private function jpegWithExif(int $orientation): string
    {
        $image = imagecreatetruecolor(40, 20);
        imagefilledrectangle($image, 0, 0, 19, 19, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 20, 0, 39, 19, (int) imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = (string) ob_get_clean();

        // EXIF の中身（TIFF 形式・リトルエンディアン）
        // IFD0：向き（0x0112）と、位置情報の場所（0x8825）／GPS IFD：北緯（GPSLatitudeRef = N）
        $tiff = 'II'.pack('v', 42).pack('V', 8)
            .pack('v', 2)
            .pack('vvV', 0x0112, 3, 1).pack('vv', $orientation, 0)
            .pack('vvVV', 0x8825, 4, 1, 38)
            .pack('V', 0)
            .pack('v', 1)
            .pack('vvV', 0x0001, 2, 2)."N\0\0\0"
            .pack('V', 0);
        $app1 = "\xFF\xE1".pack('n', 2 + 6 + strlen($tiff))."Exif\0\0".$tiff;

        // 先頭の SOI（FF D8）のすぐ後ろに EXIF を入れる
        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }

    /**
     * 保存した写真の EXIF を読む（読めなければ空の配列）
     *
     * @return array<string, mixed>
     */
    private function exifOf(string $storedPath): array
    {
        $exif = @exif_read_data(Storage::disk('public')->path($storedPath));

        return is_array($exif) ? $exif : [];
    }

    public function test_location_data_is_removed_from_uploaded_photo(): void
    {
        $jpeg = $this->jpegWithExif(1);
        // 前提：送る写真には位置情報が入っている
        $source = @exif_read_data('data://image/jpeg;base64,'.base64_encode($jpeg));
        $this->assertSame('N', $source['GPSLatitudeRef'] ?? null);

        $this->actingAs(User::factory()->create())
            ->post(route('recruitments.store'), $this->validData([
                'image' => UploadedFile::fake()->createWithContent('photo.jpg', $jpeg),
            ]))
            ->assertSessionHasNoErrors();

        $path = Recruitment::first()->image_path;
        $this->assertStringEndsWith('.jpg', $path);
        Storage::disk('public')->assertExists($path);

        // 保存した写真には、位置情報も向きの情報も残っていない
        $exif = $this->exifOf($path);
        $this->assertArrayNotHasKey('GPSLatitudeRef', $exif);
        $this->assertArrayNotHasKey('Orientation', $exif);
    }

    public function test_photo_is_rotated_by_exif_orientation_on_update(): void
    {
        $recruitment = Recruitment::factory()->create();

        // 6 は「時計回りに 90 度回して見る」写真（スマホを縦にして撮ったときなど）
        $this->actingAs($recruitment->user)
            ->put(route('recruitments.update', $recruitment), $this->validData([
                'image' => UploadedFile::fake()->createWithContent('photo.jpg', $this->jpegWithExif(6)),
            ]))
            ->assertSessionHasNoErrors();

        $image = imagecreatefromstring(Storage::disk('public')->get($recruitment->fresh()->image_path));
        $this->assertNotFalse($image);

        // 回してから保存するので、縦長になり、左にあった赤が上に来る
        $this->assertSame(20, imagesx($image));
        $this->assertSame(40, imagesy($image));
        $top = imagecolorsforindex($image, (int) imagecolorat($image, 10, 5));
        $this->assertGreaterThan(200, $top['red']);
        $this->assertLessThan(50, $top['blue']);
    }

    public function test_png_keeps_transparency(): void
    {
        $image = imagecreatetruecolor(10, 10);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127)); // 全部透明
        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        $this->actingAs(User::factory()->create())
            ->post(route('recruitments.store'), $this->validData([
                'image' => UploadedFile::fake()->createWithContent('photo.png', $png),
            ]))
            ->assertSessionHasNoErrors();

        // PNG のまま保存され、透明な部分も透明のまま
        $path = Recruitment::first()->image_path;
        $this->assertStringEndsWith('.png', $path);
        $saved = imagecreatefromstring(Storage::disk('public')->get($path));
        $this->assertNotFalse($saved);
        $this->assertSame(127, imagecolorsforindex($saved, (int) imagecolorat($saved, 5, 5))['alpha']);
    }

    public function test_gif_cannot_be_uploaded(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('recruitments.store'), $this->validData([
                'image' => UploadedFile::fake()->image('anime.gif'),
            ]))
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('recruitments', 0);
    }
}
