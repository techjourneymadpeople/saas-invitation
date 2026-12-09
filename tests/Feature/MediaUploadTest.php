<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('r2');

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->admin = User::where('email', 'admin@example.com')->first()
            ?? User::factory()->create(['email' => 'admin@example.com']);

        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin']);
        if (!$this->admin->hasRole('super-admin')) {
            $this->admin->assignRole($role);
        }
    }

    protected function tearDown(): void
    {
        MediaFile::whereIn('name', [
            'banner', 'promo', 'report', 'huge-image', 'giant-movie', 'huge-manual', 'malicious',
            'Image Item', 'Video Item', 'Document Item'
        ])->delete();

        parent::tearDown();
    }

    public function test_guest_cannot_access_media_library(): void
    {
        $response = $this->get(route('admin.media.index'));
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_media_library(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.media.index'));

        $response->assertOk();
        $response->assertViewHas(['mediaFiles', 'totalCount', 'imageCount', 'videoCount', 'documentCount']);
    }

    public function test_can_upload_image_within_10mb_limit(): void
    {
        // 2 MB fake image
        $file = UploadedFile::fake()->image('banner.png', 800, 600)->size(2048);

        $response = $this->actingAs($this->admin)->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('media_files', [
            'user_id' => $this->admin->id,
            'name' => 'banner',
        ]);

        $media = MediaFile::where('name', 'banner')->first();
        $this->assertNotNull($media);
        $this->assertTrue($media->isImage());
        $this->assertEquals('image', $media->type);
        $this->assertEquals('Gambar', $media->category_label);
    }

    public function test_cannot_upload_image_exceeding_10mb_limit(): void
    {
        // 11 MB fake image (11 * 1024 KB = 11264 KB)
        $file = UploadedFile::fake()->create('huge-image.jpg', 11264, 'image/jpeg');

        $response = $this->actingAs($this->admin)->from(route('admin.media.index'))->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $response->assertSessionHasErrors(['files']);
        $this->assertDatabaseMissing('media_files', [
            'name' => 'huge-image',
        ]);
    }

    public function test_can_upload_video_within_100mb_limit(): void
    {
        // 25 MB fake video (25 * 1024 KB = 25600 KB)
        $file = UploadedFile::fake()->create('promo.mp4', 25600, 'video/mp4');

        $response = $this->actingAs($this->admin)->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('media_files', [
            'user_id' => $this->admin->id,
            'name' => 'promo',
        ]);

        $media = MediaFile::where('name', 'promo')->first();
        $this->assertNotNull($media);
        $this->assertTrue($media->isVideo());
        $this->assertEquals('video', $media->type);
        $this->assertEquals('Video', $media->category_label);
    }

    public function test_cannot_upload_video_exceeding_100mb_limit(): void
    {
        // 105 MB fake video (105 * 1024 KB = 107520 KB)
        $file = UploadedFile::fake()->create('giant-movie.mp4', 107520, 'video/mp4');

        $response = $this->actingAs($this->admin)->from(route('admin.media.index'))->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $response->assertSessionHasErrors(['files']);
        $this->assertDatabaseMissing('media_files', [
            'name' => 'giant-movie',
        ]);
    }

    public function test_can_upload_document_within_10mb_limit(): void
    {
        // 4 MB fake document (4 * 1024 KB = 4096 KB)
        $file = UploadedFile::fake()->create('report.pdf', 4096, 'application/pdf');

        $response = $this->actingAs($this->admin)->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('media_files', [
            'user_id' => $this->admin->id,
            'name' => 'report',
        ]);

        $media = MediaFile::where('name', 'report')->first();
        $this->assertNotNull($media);
        $this->assertTrue($media->isDocument());
        $this->assertEquals('document', $media->type);
        $this->assertEquals('Dokumen', $media->category_label);
    }

    public function test_cannot_upload_document_exceeding_10mb_limit(): void
    {
        // 12 MB fake document (12 * 1024 KB = 12288 KB)
        $file = UploadedFile::fake()->create('huge-manual.pdf', 12288, 'application/pdf');

        $response = $this->actingAs($this->admin)->from(route('admin.media.index'))->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $response->assertSessionHasErrors(['files']);
        $this->assertDatabaseMissing('media_files', [
            'name' => 'huge-manual',
        ]);
    }

    public function test_cannot_upload_unsupported_file_extension(): void
    {
        $file = UploadedFile::fake()->create('malicious.exe', 500, 'application/x-msdownload');

        $response = $this->actingAs($this->admin)->from(route('admin.media.index'))->post(route('admin.media.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('admin.media.index'));
        $response->assertSessionHasErrors(['files']);
        $this->assertDatabaseMissing('media_files', [
            'name' => 'malicious',
        ]);
    }

    public function test_filtering_media_by_category_type(): void
    {
        MediaFile::create([
            'user_id' => $this->admin->id,
            'disk' => 'public',
            'path' => 'media/img.webp',
            'file_name' => 'img.webp',
            'mime_type' => 'image/webp',
            'size' => 1024,
            'name' => 'Image Item',
        ]);

        MediaFile::create([
            'user_id' => $this->admin->id,
            'disk' => 'public',
            'path' => 'media/vid.mp4',
            'file_name' => 'vid.mp4',
            'mime_type' => 'video/mp4',
            'size' => 2048,
            'name' => 'Video Item',
        ]);

        MediaFile::create([
            'user_id' => $this->admin->id,
            'disk' => 'public',
            'path' => 'media/doc.pdf',
            'file_name' => 'doc.pdf',
            'mime_type' => 'application/pdf',
            'size' => 512,
            'name' => 'Document Item',
        ]);

        // Filter Video
        $videoResponse = $this->actingAs($this->admin)->get(route('admin.media.index', ['type' => 'video']));
        $videoResponse->assertOk();
        $videoResponse->assertSee('Video Item');
        $videoResponse->assertDontSee('Image Item');
        $videoResponse->assertDontSee('Document Item');

        // Filter Image
        $imageResponse = $this->actingAs($this->admin)->get(route('admin.media.index', ['type' => 'image']));
        $imageResponse->assertOk();
        $imageResponse->assertSee('Image Item');
        $imageResponse->assertDontSee('Video Item');
        $imageResponse->assertDontSee('Document Item');

        // Filter Document
        $docResponse = $this->actingAs($this->admin)->get(route('admin.media.index', ['type' => 'document']));
        $docResponse->assertOk();
        $docResponse->assertSee('Document Item');
        $docResponse->assertDontSee('Image Item');
        $docResponse->assertDontSee('Video Item');
    }
}
