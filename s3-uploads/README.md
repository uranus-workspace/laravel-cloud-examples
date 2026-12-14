# s3-uploads

A small Laravel 13 app that stores private documents in a Laravel Cloud bucket (S3-compatible, on Cloudflare R2), two ways:

- **Through the app**, for files up to 10 MB: the browser posts the file, Laravel writes it to the bucket with `store()`.
- **Straight to the bucket**, for files up to 100 MB: the app hands the browser a presigned PUT URL from `Storage::temporaryUploadUrl()`, the browser uploads the file itself, and the app records it only after checking the object exists.

Downloads go through `/documents/{id}`, which redirects to a five-minute `Storage::temporaryUrl()`, because the bucket is private.

## Laravel Cloud settings

| Setting | Value |
| --- | --- |
| Root directory | `s3-uploads` |
| Bucket | Laravel Object Storage, private, attached as the default disk |
| Database | any; the example uses Postgres |
| Deploy command | `php artisan migrate --force` |

`league/flysystem-aws-s3-v3` is required for the bucket. Cloud injects `FILESYSTEM_DISK` and the `AWS_*` variables when the bucket is attached.

## Run it locally

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
```

Locally the default disk is `local`, so presigned uploads are not available; use the bucket's credentials or the "through the app" form.
