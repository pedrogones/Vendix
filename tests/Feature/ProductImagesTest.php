<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductConsults\Pages\ManageProductConsults;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Models\Product;
use App\Models\User;
use App\Services\Archives\ArchiveUploadService;
use Filament\Facades\Filament;
use Filament\Infolists\Components\ImageEntry;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_images_render_with_the_stores_relative_media_url(): void
    {
        config(['filament.default_filesystem_disk' => 'local']);
        Storage::fake('public', ['url' => '/media']);

        $archive = app(ArchiveUploadService::class)->upload(
            UploadedFile::fake()->image('produto.png'),
            type: 'image',
            category: 'product',
            visibility: 'public',
        );

        $product = Product::query()->create([
            'name' => 'Produto com foto',
            'slug' => 'produto-com-foto',
            'price' => 10,
            'image_id' => $archive->id,
        ]);

        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('view-any-products', 'web'));
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $imageSource = 'src="/media/'.$archive->path.'"';
        $rendersPhoto = fn (ImageEntry $entry): bool => str_contains($entry->toEmbeddedHtml(), $imageSource);
        Livewire::test(ManageProducts::class)
            ->assertSeeHtml($imageSource)
            ->mountTableAction('view', $product)
            ->assertSchemaComponentExists('product_photo', checkComponentUsing: $rendersPhoto);

        Livewire::test(ManageProductConsults::class)
            ->assertTableColumnExists('image.url', fn (ImageColumn $column): bool => $column->getImageUrl($column->getState()) === '/media/'.$archive->path, record: $product)
            ->mountTableAction('view', $product)
            ->assertSchemaComponentExists('product_photo', checkComponentUsing: $rendersPhoto);
    }
}
