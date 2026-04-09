<?php

namespace Tests\Feature;

use App\Domain\Content\Enums\MediaType;
use App\Domain\Content\Services\MediaUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class MediaValidationTest extends TestCase
{
    use RefreshDatabase;

    private MediaUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = new MediaUploadService();
    }

    public function test_image_over_5mb_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/5 MB/');

        $file = UploadedFile::fake()->image('photo.jpg')->size(6 * 1024); // 6 MB in KB

        $this->service->upload($file);
    }

    public function test_invalid_file_type_pdf_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/Unsupported file type/');

        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->service->upload($file);
    }

    public function test_valid_jpg_under_5mb_is_accepted(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 100, 100);

        $result = $this->service->upload($file);

        $this->assertArrayHasKey('file_path', $result);
        $this->assertArrayHasKey('type', $result);
        $this->assertSame(MediaType::Image, $result['type']);
        Storage::disk('public')->assertExists($result['file_path']);
    }

    public function test_video_over_50mb_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/50 MB/');

        $file = UploadedFile::fake()->create('video.mp4', 51 * 1024, 'video/mp4'); // 51 MB in KB

        $this->service->upload($file);
    }
}
