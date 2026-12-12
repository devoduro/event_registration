<?php

namespace Tests\Feature;

use App\Mail\RegistrationConfirmed;
use App\Models\Event;
use App\Models\Registrant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlyerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'a@example.com', 'password' => 'secret123']));
    }

    private function base(array $extra = []): array
    {
        return ['name' => 'Career Fair', 'is_open' => '1', 'flyer_in_email' => '1'] + $extra;
    }

    public function test_flyer_upload_is_reencoded_shown_replaced_and_removed(): void
    {
        $this->post('/admin/events', $this->base(['flyer' => UploadedFile::fake()->image('flyer.png', 2400, 3000)]))->assertSessionHasNoErrors();
        $e = Event::sole();
        $first = $e->flyer_path;
        $this->assertMatchesRegularExpression('#^flyers/[A-Za-z0-9]{24}\.jpg$#', $first);
        Storage::disk('uploads')->assertExists($first);
        [$w, $h] = getimagesizefromstring(Storage::disk('uploads')->get($first));
        $this->assertSame([1280, 1600], [$w, $h]); // longest side shrunk to 1600px

        $this->get(route('event.show', $e))->assertOk()->assertSee($e->flyerUrl())->assertSee('og:image', false);
        $this->get(route('admin.events.index'))->assertSee($e->flyerUrl());

        $this->put(route('admin.events.update', $e), $this->base(['flyer' => UploadedFile::fake()->image('new.jpg', 800, 600)]));
        $second = $e->fresh()->flyer_path;
        $this->assertNotSame($first, $second);
        Storage::disk('uploads')->assertMissing($first);

        $this->put(route('admin.events.update', $e), $this->base(['remove_flyer' => '1']));
        $this->assertNull($e->fresh()->flyer_path);
        Storage::disk('uploads')->assertMissing($second);
    }

    public function test_non_images_and_oversized_files_are_refused(): void
    {
        $this->post('/admin/events', $this->base(['flyer' => UploadedFile::fake()->create('flyer.pdf', 100, 'application/pdf')]))->assertSessionHasErrors('flyer');
        $this->post('/admin/events', $this->base(['flyer' => UploadedFile::fake()->image('big.jpg')->size(11000)]))->assertSessionHasErrors('flyer');
        // Named like an image but not one: GD can't decode it.
        $this->post('/admin/events', $this->base(['flyer' => UploadedFile::fake()->createWithContent('fake.jpg', "\xFF\xD8\xFF<?php echo 1;")]))->assertSessionHasErrors('flyer');
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_deleting_event_deletes_flyer_file(): void
    {
        $this->post('/admin/events', $this->base(['flyer' => UploadedFile::fake()->image('f.jpg', 400, 500)]));
        $e = Event::sole();
        $path = $e->flyer_path;
        $this->delete(route('admin.events.destroy', $e));
        Storage::disk('uploads')->assertMissing($path);
    }

    public function test_email_embeds_flyer_only_when_enabled(): void
    {
        $e = Event::create(['name' => 'Fair', 'flyer_in_email' => true]);
        $e->forceFill(['flyer_path' => 'flyers/test.jpg'])->save();
        @mkdir(public_path('uploads/flyers'), 0777, true);
        $file = public_path('uploads/flyers/test.jpg');
        $created = ! is_file($file);
        if ($created) {
            imagejpeg(imagecreatetruecolor(10, 10), $file);
        }
        $r = Registrant::create(['event_id' => $e->id, 'full_name' => 'Ama Mensah', 'phone' => '0241234567', 'email' => 'a@b.com', 'region' => 'Oti', 'residential_location' => 'Dambai']);

        try {
            $this->assertStringContainsString('alt="Fair flyer"', (new RegistrationConfirmed($r))->render());
            $e->update(['flyer_in_email' => false]);
            $this->assertStringNotContainsString('alt="Fair flyer"', (new RegistrationConfirmed($r->fresh()))->render());
        } finally {
            if ($created) {
                unlink($file);
            }
        }
    }
}
