<?php

use App\Livewire\DocumentSettings\Edit;
use App\Livewire\DocumentSettings\Index;
use App\Models\ChecklistTemplates;
use App\Models\DocumentTemplates;
use App\Models\User;
use App\Support\DocumentLogo;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());
});

/** The bundled seal as it is printed when a template has no logo of its own. */
function defaultLogoDataUri(): string
{
    return 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('gbtrghsc_logo_print.png')));
}

/** @return list<string> */
function logoFiles(): array
{
    return Storage::disk('local')->allFiles('document-logos');
}

function editTemplate(?DocumentTemplates $template = null): Testable
{
    return Livewire::test(Edit::class)->call('open', $template?->id);
}

function uploadLogo(DocumentTemplates $template, string $name, string $contents): Testable
{
    return editTemplate($template)->set('form.logo', UploadedFile::fake()->createWithContent($name, $contents))->call('save');
}

/** A template that has its own logo file. */
function templateWithLogo(array $attributes = []): DocumentTemplates
{
    return DocumentTemplates::factory()->create(['logo' => DocumentLogo::store(imageBytes(12, 12)), ...$attributes]);
}

it('adds a template with the default logo and lists it', function () {
    editTemplate()
        ->set('form.name', 'Ward copy')
        ->set('form.entity_name', 'Another Hospital')
        ->set('form.entity_address', 'Tacloban City')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('document-template-saved');

    $template = DocumentTemplates::query()->sole();
    expect($template->only(['name', 'entity_name', 'entity_address', 'service_line', 'logo']))->toBe([
        'name' => 'Ward copy', 'entity_name' => 'Another Hospital', 'entity_address' => 'Tacloban City', 'service_line' => null, 'logo' => null,
    ])->and($template->logoDataUri())->toBe(defaultLogoDataUri());

    Livewire::test(Index::class)->assertSee(['Ward copy', 'Another Hospital']);
});

it('edits a template, emptying the optional lines', function () {
    $template = DocumentTemplates::factory()->create(['service_line' => 'ICT']);

    editTemplate($template)
        ->assertSet('form.name', $template->name)
        ->set('form.entity_name', 'Changed Hospital')
        ->set('form.entity_address', '')
        ->set('form.service_line', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($template->fresh()->only(['entity_name', 'entity_address', 'service_line']))
        ->toBe(['entity_name' => 'Changed Hospital', 'entity_address' => null, 'service_line' => null]);
});

it('refuses missing, overlong, duplicate or unknown values', function (string $property, string $value) {
    DocumentTemplates::factory()->create(['name' => 'Taken']);
    $template = DocumentTemplates::factory()->create(['name' => 'Mine']);

    editTemplate($template)->set($property, $value)->call('save')->assertHasErrors([$property]);

    expect($template->fresh()->name)->toBe('Mine');
})->with([
    'no name' => ['form.name', ''],
    'long name' => ['form.name', str_repeat('a', 101)],
    'name already used' => ['form.name', 'Taken'],
    'unknown layout' => ['form.body', 'something_else'],
    'no hospital name' => ['form.entity_name', ''],
    'long hospital name' => ['form.entity_name', str_repeat('a', 151)],
    'long address' => ['form.entity_address', str_repeat('a', 151)],
    'long service line' => ['form.service_line', str_repeat('a', 151)],
]);

it('stores an uploaded PNG or JPG privately under a generated name', function (string $type, string $mime) {
    $template = DocumentTemplates::factory()->create();
    $bytes = imageBytes(2000, 2000, $type);

    uploadLogo($template, "seal.{$type}", $bytes)->assertHasNoErrors();

    expect(logoFiles())->toHaveCount(1)
        ->and($template->fresh()->logo)->toBe(logoFiles()[0])->not->toContain('seal')
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and($template->fresh()->logoDataUri())->toBe("data:{$mime};base64,".base64_encode($bytes));
})->with([['png', 'image/png'], ['jpg', 'image/jpeg']]);

it('removes the old file when a logo is replaced', function () {
    $template = templateWithLogo();
    $first = $template->logo;

    uploadLogo($template, 'second.png', imageBytes(30, 30))->assertHasNoErrors();

    expect(logoFiles())->toHaveCount(1)->and($template->fresh()->logo)->not->toBe($first);
});

it('goes back to the default logo only when the change is saved', function () {
    $template = templateWithLogo();
    $modal = editTemplate($template)->call('useDefaultLogo');

    expect($template->fresh()->logo)->not->toBeNull()->and(logoFiles())->toHaveCount(1);

    $modal->call('save')->assertHasNoErrors();

    expect($template->fresh()->logo)->toBeNull()->and(logoFiles())->toBe([]);
});

it('falls back to the default logo when the file has gone', function () {
    $template = templateWithLogo();
    Storage::disk('local')->delete($template->logo);

    expect($template->logoDataUri())->toBe(defaultLogoDataUri());
    Livewire::test(Index::class)->assertOk();
});

it('refuses a file that is not a usable PNG or JPG within the limits, keeping the current logo', function (string $name, Closure $contents) {
    $template = templateWithLogo();

    uploadLogo($template, $name, $contents())->assertHasErrors(['form.logo']);

    expect(logoFiles())->toBe([$template->logo])->and($template->fresh()->logo)->toBe($template->logo);
})->with([
    'SVG' => ['logo.svg', fn () => '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><script>alert(1)</script></svg>'],
    'SVG renamed to .png' => ['logo.png', fn () => '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>'],
    // Harmless on purpose: antivirus blocks a temporary file that looks like a web shell.
    'PHP renamed to .png' => ['logo.png', fn () => '<?php echo "not an image"; ?>'],
    'GIF renamed to .png' => ['logo.png', function () {
        $image = imagecreatetruecolor(5, 5);
        ob_start();
        imagegif($image);

        return ob_get_clean();
    }],
    'real PNG named .php' => ['logo.php', fn () => imageBytes()],
    'damaged PNG' => ['logo.png', fn () => substr(imageBytes(200, 200), 0, 40)],
    'too wide' => ['logo.png', fn () => imageBytes(2001, 10)],
    'too tall' => ['logo.png', fn () => imageBytes(10, 2001)],
    'over 2 MB' => ['logo.png', fn () => imageBytes().str_repeat("\0", 2100 * 1024)],
]);

it('leaves no file behind when another field is refused', function () {
    $template = DocumentTemplates::factory()->create();

    editTemplate($template)
        ->set('form.logo', UploadedFile::fake()->createWithContent('logo.png', imageBytes()))
        ->set('form.entity_name', '')
        ->call('save')
        ->assertHasErrors(['form.entity_name']);

    expect(logoFiles())->toBe([])->and($template->fresh()->logo)->toBeNull();
});

it('serves no public address for an uploaded logo', function () {
    $path = templateWithLogo()->logo;
    auth()->logout();

    foreach (["/storage/{$path}", "/{$path}"] as $url) {
        expect($this->get($url)->status())->toBeIn([403, 404]);
    }
});

it('duplicates a template under a free name with its own logo file', function () {
    $original = templateWithLogo(['name' => 'Ward', 'entity_name' => 'Ward Hospital', 'service_line' => 'ICT']);
    $page = Livewire::test(Index::class);

    $page->call('duplicate', $original->id)->call('duplicate', $original->id);

    $copy = DocumentTemplates::query()->where('name', 'Ward (copy)')->sole();
    expect(DocumentTemplates::query()->where('name', 'Ward (copy 2)')->exists())->toBeTrue()
        ->and($copy->only(['body', 'entity_name', 'entity_address', 'service_line']))->toBe($original->only(['body', 'entity_name', 'entity_address', 'service_line']))
        ->and($copy->logo)->not->toBe($original->logo)
        ->and(Storage::disk('local')->get($copy->logo))->toBe(Storage::disk('local')->get($original->logo))
        ->and(logoFiles())->toHaveCount(3);
});

it('keeps the copy of a name of the longest length within the limit', function () {
    $original = DocumentTemplates::factory()->create(['name' => str_repeat('n', 100)]);

    Livewire::test(Index::class)->call('duplicate', $original->id)->call('duplicate', $original->id);

    $names = DocumentTemplates::query()->whereKeyNot($original->id)->pluck('name');
    expect($names->map(fn (string $name) => mb_strlen($name))->all())->toBe([100, 100])
        ->and($names->unique())->toHaveCount(2);
});

it('leaves the other\'s logo alone when one of a template and its copy changes', function (Closure $change) {
    $original = templateWithLogo();
    $copy = $original->duplicate();
    $bytes = Storage::disk('local')->get($original->logo);

    $change($copy);

    expect($original->fresh()->logo)->toBe($original->logo)
        ->and(Storage::disk('local')->get($original->logo))->toBe($bytes);
})->with([
    'replaced' => [fn (DocumentTemplates $copy) => uploadLogo($copy, 'new.png', imageBytes(30, 30))->assertHasNoErrors()],
    'default chosen' => [fn (DocumentTemplates $copy) => editTemplate($copy)->call('useDefaultLogo')->call('save')->assertHasNoErrors()],
    'deleted' => [fn (DocumentTemplates $copy) => Livewire::test(Index::class)->call('delete', $copy->id)],
]);

it('deletes an unused template together with its logo file', function () {
    $template = templateWithLogo();

    Livewire::test(Index::class)->call('delete', $template->id);

    expect($template->fresh())->toBeNull()->and(logoFiles())->toBe([]);
});

it('refuses to delete a template any checklist version uses, however it is asked', function (bool $active) {
    $template = templateWithLogo();
    ChecklistTemplates::factory()->create(['document_template_id' => $template->id, 'is_active' => $active]);

    Livewire::test(Index::class)->call('delete', $template->id)->assertOk();

    expect($template->deleteIfUnused())->toBeFalse()
        ->and($template->fresh())->not->toBeNull()
        ->and(logoFiles())->toBe([$template->logo]);
    // The database refuses it too.
    expect(fn () => $template->delete())->toThrow(QueryException::class);
})->with(['active version' => true, 'old version' => false]);

it('answers an unknown template id with "not found"', function (string $component, string $action) {
    Livewire::test($component)->call($action, 999999)->assertNotFound();

    expect(DocumentTemplates::count())->toBe(0);
})->with([
    'open' => [Edit::class, 'open'],
    'duplicate' => [Index::class, 'duplicate'],
    'delete' => [Index::class, 'delete'],
]);

it('does not let the browser change which template is being saved', function () {
    $template = DocumentTemplates::factory()->create();

    editTemplate($template)->set('form.id', DocumentTemplates::factory()->create()->id);
})->throws(Exception::class, 'Cannot update locked property');

it('shows the list to administrators only', function () {
    $this->get(route('document-settings.index'))->assertOk();

    $this->actingAs(User::factory()->create())->get(route('document-settings.index'))->assertForbidden();
    Livewire::test(Index::class)->assertForbidden();

    auth()->logout();
    $this->get(route('document-settings.index'))->assertRedirect(route('login'));
});

it('refuses every action to someone who is not an administrator', function (Closure $attempt) {
    $template = templateWithLogo(['name' => 'Kept']);
    $pages = ['list' => Livewire::test(Index::class), 'modal' => editTemplate($template)->set('form.name', 'Hijacked')];
    $this->actingAs(User::factory()->create());

    $attempt($pages, $template)->assertForbidden();

    expect(DocumentTemplates::query()->pluck('name', 'id')->all())->toBe([$template->id => 'Kept'])
        ->and(logoFiles())->toBe([$template->logo]);
})->with([
    'duplicate' => [fn ($pages, $template) => $pages['list']->call('duplicate', $template->id)],
    'delete' => [fn ($pages, $template) => $pages['list']->call('delete', $template->id)],
    'open' => [fn ($pages, $template) => $pages['modal']->call('open', $template->id)],
    'save' => [fn ($pages) => $pages['modal']->call('save')],
    'default logo' => [fn ($pages) => $pages['modal']->call('useDefaultLogo')],
    'upload' => [fn ($pages) => $pages['modal']->set('form.logo', UploadedFile::fake()->createWithContent('logo.png', imageBytes()))],
]);

it('says how many checklist versions a change will affect', function () {
    $template = DocumentTemplates::factory()->create();

    editTemplate($template)->assertDontSee('uses this template');

    ChecklistTemplates::factory()->create(['document_template_id' => $template->id]);

    editTemplate($template)->assertSee('1 checklist version uses this template');
});
