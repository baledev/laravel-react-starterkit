<?php

use App\Actions\Attachments\AttachFiles;
use App\Concerns\AttachmentValidationRules;
use App\Concerns\HasAttachments;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;

/**
 * A user stands in for the record that owns files, since none of the
 * application's models does yet.
 */
class AttachmentOwner extends User
{
    use HasAttachments;

    protected $table = 'users';
}

beforeEach(function () {
    Storage::fake('local');

    $this->user = User::factory()->create();
});

function uploadAs(User $user, ?UploadedFile $file = null): TestResponse
{
    return test()->actingAs($user)->postJson(route('attachments.store'), [
        'file' => $file ?? UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf'),
    ]);
}

it('stores an upload on private storage under a name of its own', function () {
    $response = uploadAs($this->user)->assertCreated()->assertJsonPath('name', 'invoice.pdf');

    $attachment = Attachment::query()->findOrFail($response->json('id'));

    expect($attachment->path)->toStartWith('attachments/')->toEndWith('.pdf')->not->toContain('invoice')
        ->and($attachment->uploaded_by)->toBe($this->user->id)
        ->and($attachment->attachable_id)->toBeNull();

    Storage::disk('local')->assertExists($attachment->path);
});

it('rejects uploads that are too large, of another type, or missing', function (?UploadedFile $file) {
    $this->actingAs($this->user)->postJson(route('attachments.store'), $file ? ['file' => $file] : [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    expect(Attachment::query()->count())->toBe(0);
})->with([
    'too large' => fn () => UploadedFile::fake()->create('big.pdf', config('attachments.max_kilobytes') + 1, 'application/pdf'),
    'script' => fn () => UploadedFile::fake()->create('shell.php', 1, 'text/x-php'),
    'disguised script' => function () {
        $path = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($path, '<?php echo 1;');

        return new UploadedFile($path, 'image.png', null, null, true);
    },
    'missing' => fn () => null,
]);

it('requires a signed-in user', function () {
    $this->postJson(route('attachments.store'), ['file' => UploadedFile::fake()->create('a.pdf', 1)])->assertUnauthorized();
});

it('lets only the uploader read a file that is not attached yet', function () {
    $attachment = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));

    $this->actingAs($this->user)->get(route('attachments.show', $attachment))
        ->assertOk()
        ->assertDownload('invoice.pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $this->actingAs(User::factory()->create())->get(route('attachments.show', $attachment))->assertForbidden();
});

it('follows the authorization of the record once the file is attached', function () {
    Gate::define('view', fn (User $user, AttachmentOwner $owner): bool => $user->id === $owner->id);
    Gate::define('update', fn (User $user, AttachmentOwner $owner): bool => $user->id === $owner->id);

    $owner = AttachmentOwner::query()->findOrFail($this->user->id);
    $attachment = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));

    app(AttachFiles::class)->handle($owner, [$attachment->id]);

    expect($owner->attachments)->toHaveCount(1);

    $this->actingAs($this->user)->get(route('attachments.show', $attachment))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('attachments.show', $attachment))->assertForbidden();
});

it('removes a file together with its stored copy', function () {
    $attachment = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));

    $this->actingAs(User::factory()->create())->deleteJson(route('attachments.destroy', $attachment))->assertForbidden();

    $this->actingAs($this->user)->deleteJson(route('attachments.destroy', $attachment))->assertNoContent();

    expect(Attachment::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->path);
});

it('deletes the files of a record that is deleted', function () {
    $owner = AttachmentOwner::query()->findOrFail($this->user->id);
    $attachment = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));
    app(AttachFiles::class)->handle($owner, [$attachment->id]);

    $owner->attachments()->each(fn (Attachment $attachment) => $attachment->delete());

    Storage::disk('local')->assertMissing($attachment->path);
});

it('accepts only the signed-in user\'s own unattached uploads as form input', function () {
    $mine = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));
    $theirs = Attachment::query()->findOrFail(uploadAs(User::factory()->create())->json('id'));
    $attached = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));
    app(AttachFiles::class)->handle(AttachmentOwner::query()->findOrFail($this->user->id), [$attached->id]);

    $rules = (new class
    {
        use AttachmentValidationRules;

        /** @return array<string, mixed> */
        public function rules(): array
        {
            return $this->attachmentRules();
        }
    })->rules();

    $this->actingAs($this->user);

    expect(Validator::make(['attachments' => [$mine->id]], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['attachments' => [$theirs->id]], $rules)->fails())->toBeTrue()
        ->and(Validator::make(['attachments' => [$attached->id]], $rules)->fails())->toBeTrue()
        ->and(Validator::make(['attachments' => [$mine->id, $mine->id]], $rules)->fails())->toBeTrue();
});

it('prunes uploads that were never attached', function () {
    $stale = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));
    $stale->forceFill(['created_at' => now()->subHours(config('attachments.unattached_ttl_hours') + 1)])->save();
    $fresh = Attachment::query()->findOrFail(uploadAs($this->user)->json('id'));

    $this->artisan('model:prune', ['--model' => Attachment::class])->assertSuccessful();

    expect(Attachment::query()->pluck('id')->all())->toBe([$fresh->id]);
    Storage::disk('local')->assertMissing($stale->path);
});
