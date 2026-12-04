<?php

namespace Tests\Feature;

use Facades\Statamic\Fields\Validator as FieldValidator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Statamic\Facades\AssetContainer;
use Statamic\Rules\AllowedFile;
use Tests\TestCase;

/** The rules the control panel applies to every upload into the pub_images container. */
class AssetUploadRulesTest extends TestCase
{
    private function passes(UploadedFile $file): bool
    {
        $rules = collect(AssetContainer::find('pub_images')->validationRules())
            ->map(fn ($rule) => FieldValidator::parse($rule))
            ->all();

        return Validator::make(['file' => $file], ['file' => array_merge(['file', new AllowedFile], $rules)])->passes();
    }

    public function test_the_container_has_upload_rules(): void
    {
        $rules = AssetContainer::find('pub_images')->validationRules();

        $this->assertContains('image', $rules);
        $this->assertContains('mimes:jpg,jpeg,png,webp', $rules);
        $this->assertContains('max:8192', $rules);
    }

    public function test_a_normal_photo_is_accepted(): void
    {
        $this->assertTrue($this->passes(UploadedFile::fake()->image('bar.jpg', 1200, 800)));
        $this->assertTrue($this->passes(UploadedFile::fake()->image('bar.webp', 1200, 800)));
    }

    public function test_executable_and_script_files_are_refused(): void
    {
        foreach (['shell.php', 'shell.phtml', 'run.sh', 'page.html', 'x.js'] as $name) {
            $this->assertFalse($this->passes(UploadedFile::fake()->createWithContent($name, '<?php echo 1;')), $name);
        }
    }

    public function test_a_php_file_renamed_to_an_image_is_refused(): void
    {
        $this->assertFalse($this->passes(UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]);')));
    }

    public function test_svg_gif_and_pdf_are_refused(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->assertFalse($this->passes(UploadedFile::fake()->createWithContent('logo.svg', $svg)));
        $this->assertFalse($this->passes(UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')));
        $this->assertFalse($this->passes(UploadedFile::fake()->image('anim.gif', 1200, 800)));
    }

    public function test_oversize_and_tiny_images_are_refused(): void
    {
        $this->assertFalse($this->passes(UploadedFile::fake()->image('huge.jpg', 1200, 800)->size(9000)));
        $this->assertFalse($this->passes(UploadedFile::fake()->image('tiny.jpg', 200, 100)));
    }

    public function test_the_upload_folder_refuses_to_run_scripts(): void
    {
        $htaccess = file_get_contents(public_path('assets/pub-images/.htaccess'));

        $this->assertStringContainsString('php', $htaccess);
        $this->assertStringContainsString('Require all denied', $htaccess);
    }
}
