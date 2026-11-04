<?php

namespace Laraloop\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Laraloop\Details\Detail;
use Laraloop\Details\Entries\FileEntry;
use Laraloop\Details\Entries\ImageEntry;
use Laraloop\Forms\Fields\File;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\Grid;
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tables\Columns\ImageColumn;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Tables\Table;
use Laraloop\Tests\Fixtures\UploadParent;
use Laraloop\Tests\Fixtures\UploadRecord;
use Laraloop\Tests\Fixtures\UploadResource;
use Laraloop\Tests\Fixtures\UploadTestCase;

class ResourceFileAccessTest extends UploadTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        UploadResource::$tableDefinition = Table::make()->columns([FileColumn::make('attachment')->disk('uploads')->originalNameAttribute('attachment_name')->sizeAttribute('attachment_size'), ImageColumn::make('cover')->disk('uploads')->fromJson()]);
        UploadResource::$detailDefinition = Detail::make()->schema([Card::make()->schema([Grid::make()->schema([FileEntry::make('attachment')->disk('uploads'), ImageEntry::make('cover')->disk('uploads')->fromJson()])])]);
    }

    private function url(UploadRecord $record, string $surface = 'table', string $component = 'attachment', string $purpose = 'download'): string
    {
        return '/uploads/files/_files/'.$record->id.'/'.$surface.'/'.$component.'/'.$purpose;
    }

    public function test_table_and_nested_detail_read_independently_of_form_and_headers_are_private(): void
    {
        $record = $this->existing();
        UploadResource::$definition = Form::make()->schema([Text::make('title')]);
        $index = $this->page('/uploads/files')->assertOk();
        $url = $index->json('props.table.rows.0.cells.attachment.downloadUrl');
        $this->assertStringNotContainsString('old/document.txt', $url);
        $response = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertSame('old contents', $response->streamedContent());
        $this->get($this->url($record, 'detail'))->assertOk();
        $this->page('/uploads/files/'.$record->id)->assertOk();
        $this->get($this->url($record, 'form'))->assertNotFound();
        UploadResource::$definition = Form::make()->schema([File::make('attachment')->onlyOnCreate()]);
        $this->get($this->url($record, 'form'))->assertNotFound();
        $this->get($this->url($record, 'detail', 'missing'))->assertNotFound();
        $this->get($this->url($record, 'table', 'attachment', 'preview'))->assertNotFound();
        $index->assertJsonPath('props.table.rows.0.cells.cover.src', null);
    }

    public function test_each_origin_rechecks_its_query_and_policy_without_hiding_table_row(): void
    {
        $record = $this->existing();
        $this->actingAs($this->user(['read_posts' => false]));
        $this->page('/uploads/files')->assertOk()->assertJsonCount(1, 'props.table.rows')->assertJsonPath('props.table.rows.0.cells.attachment.downloadUrl', null);
        $this->get($this->url($record))->assertForbidden();
        $this->get($this->url($record, 'detail'))->assertForbidden();
        $this->get($this->url($record, 'form'))->assertOk();
        $this->page('/uploads/files/'.$record->id.'/edit')->assertOk();
        $this->actingAs($this->user(['manage_posts' => false]));
        $this->get($this->url($record, 'form'))->assertForbidden();
        $this->get($this->url($record, 'detail'))->assertOk();
        $this->actingAs($this->user(['view_posts' => false]));
        $this->get($this->url($record))->assertForbidden();
        $this->actingAs($this->user(['panel' => false]));
        $this->get($this->url($record))->assertForbidden();
        $this->actingAs($this->user());
        $record->update(['status' => 'draft']);
        $this->get($this->url($record))->assertNotFound();
        $this->get($this->url($record, 'detail'))->assertOk();
        $record->update(['user_id' => 2]);
        $this->get($this->url($record, 'detail'))->assertNotFound();
    }

    public function test_soft_deleted_records_follow_surface_capability(): void
    {
        $record = $this->existing();
        $record->delete();
        $this->get($this->url($record))->assertNotFound();
        $this->get($this->url($record, 'detail'))->assertOk();
        $this->get($this->url($record, 'form'))->assertNotFound();
        UploadResource::$tableDefinition->filters([TrashedFilter::make()]);
        $this->get($this->url($record))->assertOk();
    }

    public function test_link_uses_current_reference_and_missing_file_does_not_break_form(): void
    {
        $record = $this->existing();
        $url = $this->url($record);
        Storage::disk('uploads')->put('new.txt', 'new content');
        $record->update(['attachment' => 'new.txt', 'attachment_name' => "C:\\fakepath\\café.txt\r\n"]);
        $response = $this->get($url.'?path=old/document.txt&disk=other&revision=old')->assertOk();
        $this->assertSame('new content', $response->streamedContent());
        $this->assertStringContainsString('filename*=', $response->headers->get('Content-Disposition'));
        Storage::disk('uploads')->delete('new.txt');
        $this->get($url)->assertNotFound();
        $this->page('/uploads/files/'.$record->id.'/edit')->assertOk();
        $record->update(['attachment' => null]);
        $this->get($url)->assertNotFound();
        $this->page('/uploads/files')->assertJsonPath('props.table.rows.0.cells.attachment', null);
    }

    public function test_preview_inspects_stored_bytes_instead_of_metadata(): void
    {
        $record = $this->existing();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jh9sAAAAASUVORK5CYII=');
        Storage::disk('uploads')->put('cover.bin', $png);
        $record->update(['cover' => ['path' => 'cover.bin', 'originalName' => 'cover.png', 'size' => strlen($png), 'mimeType' => 'image/png', 'extension' => 'png']]);
        $url = $this->url($record, 'table', 'cover', 'preview');
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($png, $response->streamedContent());
        $this->get($this->url($record, 'table', 'cover', 'download'))->assertNotFound();
        $this->get($this->url($record, 'form', 'cover', 'download'))->assertOk();
        Storage::disk('uploads')->put('cover.bin', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $this->get($url)->assertNotFound();
        Storage::disk('uploads')->put('cover.bin', '<html>active</html>');
        $this->get($url)->assertNotFound();
    }

    public function test_related_lookup_preserves_parent_and_local_table_without_index_query(): void
    {
        $parent = UploadParent::create(['title' => 'Parent', 'user_id' => 1]);
        $other = UploadParent::create(['title' => 'Other', 'user_id' => 1]);
        $record = $this->existing();
        $record->update(['post_id' => $parent->id, 'status' => 'draft']);
        $url = '/uploads/parents/'.$parent->id.'/uploads/_files/'.$record->id.'/table/attachment/download';
        $this->get($url)->assertOk();
        $this->get(str_replace('/parents/'.$parent->id.'/', '/parents/'.$other->id.'/', $url))->assertNotFound();
        $record->update(['title' => 'hidden-related']);
        $this->get($url)->assertNotFound();
        $record->update(['title' => 'Visible']);
        $parent->update(['user_id' => 2]);
        $this->get($url)->assertNotFound();
    }
}
