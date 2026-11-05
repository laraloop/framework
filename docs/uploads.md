# File and Image uploads

[Package guide](../README.md)

## Private File and Image uploads

Resource Create/Edit forms (page, Dialog or panel, including Related) support one file per
Field. Configure an existing **private** Laravel Storage disk explicitly; no public storage
link is needed. The host owns the database columns and casts.

```php
use Laraloop\Forms\Fields\{File, Image};
use Laraloop\Tables\Columns\{FileColumn, ImageColumn};
use Laraloop\Details\Entries\{FileEntry, ImageEntry};

File::make('document')->disk('post_media')->directory('documents')
    ->acceptedFileTypes(['text/plain', 'application/pdf'])->maxSize(2 * 1024 * 1024)
    ->storeOriginalName('document_name')->storeSize('document_size')
    ->storeExtension('document_extension')->rules(['required']);
Image::make('cover')->disk('post_media')->directory('covers')->maxSize(2 * 1024 * 1024)
    ->storeAsJson()->mode('dropzone')->dimensions(maxWidth: 1600, maxHeight: 1600)
    ->rules(['nullable'])->pruneAtRemove()->pruneAtReplace();

FileColumn::make('document')->disk('post_media')
    ->originalNameAttribute('document_name')->sizeAttribute('document_size');
FileEntry::make('document')->disk('post_media')
    ->originalNameAttribute('document_name')->sizeAttribute('document_size');
ImageColumn::make('cover')->disk('post_media')->fromJson()->imageWidth(72);
ImageEntry::make('cover')->disk('post_media')->fromJson()->imageWidth(240);
```

The path field is a nullable string; mapped name/extension are nullable strings and size
is a nullable integer cast. A JSON field needs a nullable JSON column and an Eloquent
`array` cast. Its fixed keys are `path`, `originalName`, `size`, `mimeType`, `extension`;
JSON and separate metadata mappings are mutually exclusive. Null means no reference.
Both persistence and reading select their format explicitly; no shape inference occurs.

`maxSize()` is required and uses **bytes**, including the boundary. File requires exact
MIME types; Image defaults to JPEG/PNG/WebP and accepts only subsets, with optional positive
pixel bounds. The server checks actual upload bytes, independently of browser hints.
`mode()` accepts `input` (default) or `dropzone`. Directory defaults to `laraloop/files` and
must be relative. Metadata attributes cannot collide with participating Fields or other
file mappings. Laravel rules control presence: `required` accepts a trusted existing file
on keep and rejects removal; keep is not rechecked against new-upload limits. Absent Fields
are not overwritten. Nonparticipating Fields have no upload effects.

The browser sends a keep/remove/replace draft, never disk/path or trusted metadata. New
uploads use generated filenames after the **whole** Form passes validation. Inertia owns
multipart encoding; Edit uploads use POST with `_method=patch`. Empty lists survive through
the reserved `_laraloop_empty_arrays` marker; do not declare a Field with that name. File
choice remains local until Save, and Undo restores the persisted reference. Laravel/PHP
request-body limits still apply: configure `upload_max_filesize` and `post_max_size` above
your application limits, allowing multipart overhead.

FileColumn/FileEntry work independently of the Form. Download/preview URLs re-resolve the
current Resource component and record: Panel/viewAny plus view for Table/Detail, update
for Form; Related also verifies the parent and native relation. Table uses its index query,
Related uses common/local relation queries, and Detail retains its allowed trashed scope.
No transient list criteria are carried by file URLs. Responses are private/no-store with
nosniff, downloads are attachments, and preview streams only detected raster MIME types.
Denied row access removes the URL, not the row. Missing files return 404 and remain
replaceable in Edit. Image URL mode remains unchanged; `src()` and `disk()` are exclusive.

Cleanup is conservative. `pruneAtRemove()` and `pruneAtReplace()` default to false and are
independent opt-ins. Old files are removed only after confirmed persistence of the expected
reference and commit on the model connection. Pre-save failure cleans only newly generated
paths; uncertain SQL outcomes, failed afterSave, external rollback, deleted records and
references changed by hooks retain files. Cleanup failures use Laravel reporting and do
not turn an already successful save into an error. The host must not opt into pruning
shared files. There is no crash recovery, general garbage collector or pruneAtDelete.
Account/Action parameters, storage-backed Widgets, multiple uploads, SVG uploads and remote
imports are not supported.
