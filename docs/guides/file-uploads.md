# File and Image Uploads

File and Image Fields upload one file per attribute in Resource Create and Edit Forms, including Dialogs and Related Forms. Configure private Laravel storage and let Laraloop serve authorized downloads and previews.

## Prepare private storage

Add a dedicated disk to the `disks` array in `config/filesystems.php`:

```php
'post_media' => [
    'driver' => 'local',
    'root' => storage_path('app/private/post-media'),
    'visibility' => 'private',
    'throw' => true,
],
```

The application process must be able to write there. No public storage link is needed. Configure PHP's `upload_max_filesize` and `post_max_size` above your application limits, allowing room for multipart overhead.

## File

Add nullable string columns `document` and `document_name` to `posts`. The first stores a generated path, the second the original filename. Add this declaration to the Resource Form schema:

```php
use Laraloop\Forms\Fields\File;

File::make('document')->label('Document')
    ->disk('post_media')->directory('documents')
    ->acceptedFileTypes(['application/pdf', 'text/plain'])
    ->maxSize(2 * 1024 * 1024)
    ->storeOriginalName('document_name')
    ->rules(['nullable']);
```

An explicit disk, accepted MIME types and maximum size are required. `maxSize()` uses bytes. MIME types must be exact, without wildcards; the server checks the uploaded file independently of browser hints. Directories are relative to the disk root; the default is `laraloop/files`.

Optional `storeSize('document_size')` needs a nullable integer column and integer cast. `storeExtension('document_extension')` needs a nullable string column. These metadata attributes must not also be declared as editable Fields or used by another file mapping.

## Image

Add a nullable JSON column named `cover` and an Eloquent `array` cast. Use this Field for a cover image:

```php
use Laraloop\Forms\Fields\Image;

Image::make('cover')->label('Cover image')
    ->disk('post_media')->directory('covers')
    ->storeAsJson()->mode('dropzone')
    ->maxSize(2 * 1024 * 1024)
    ->dimensions(maxWidth: 1600, maxHeight: 1600)
    ->rules(['nullable']);
```

Image accepts JPEG, PNG and WebP by default. `acceptedFileTypes()` can restrict that set; SVG is not supported. `dimensions()` accepts positive pixel bounds. Input mode is `input` by default; `dropzone` adds the drop surface.

JSON storage contains `path`, `originalName`, `size`, `mimeType` and `extension`. It cannot be combined with separate metadata mappings. Null means no reference; reads must select the same storage format explicitly.

## Keep, replace and remove

Choosing a file changes the local Form draft until Save. Undo restores the persisted reference. Existing files can be kept, replaced or removed; `required` allows a trusted existing file to be kept but rejects removal.

New files are stored with generated names only after the whole Form validates. Existing files kept unchanged are not rechecked against new-upload size limits. Missing or nonparticipating Fields have no upload effect. A missing stored file returns 404 but remains replaceable from Edit.

## Read files and images

In the Resource Table’s `columns()` list, add these declarations and imports:

```php
use Laraloop\Tables\Columns\FileColumn;
use Laraloop\Tables\Columns\ImageColumn;

FileColumn::make('document')->label('Document')
    ->disk('post_media')->originalNameAttribute('document_name');

ImageColumn::make('cover')->label('Cover')
    ->disk('post_media')->fromJson()->imageWidth(72);
```

Use `FileEntry` and `ImageEntry` from `Laraloop\Details\Entries` for the Detail equivalents. Metadata and JSON options belong to the reading component as well as the Field.

Download and preview requests recheck the record and permissions. Table/Detail reads require `view`; Form reads require `update`; Related reads also check the parent relationship. Private responses are not public storage URLs. An ImageColumn with `src()` instead reads an ordinary image URL; `src()` and storage-backed `disk()` are mutually exclusive.

## Cleanup

Files are retained by default. Add `pruneAtRemove()` and/or `pruneAtReplace()` to the Field only when the file is not shared elsewhere. Old files are removed after confirmed persistence and commit of the expected new reference.

Failures before saving clean only newly generated files. Uncertain saves, failed `afterSave()` hooks, rollback and changed references retain files for the host to reconcile. Record deletion does not automatically delete its files; there is no `pruneAtDelete()` or general garbage collector.

Uploads are not supported in Account Forms, Action parameters or storage-backed Widgets. Multiple uploads and remote imports are outside this API.
