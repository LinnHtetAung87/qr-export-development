<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Persist uploaded product images in the database (Neon Postgres in
 * production) instead of the ephemeral container disk, where files
 * under storage/app/public are lost on every redeploy/restart.
 *
 * The image bytes are stored base64-encoded in a text column rather
 * than bytea: base64 text behaves identically on Postgres, MySQL and
 * the SQLite fallback, and avoids PDO bytea stream/escaping quirks
 * when reading the value back through Eloquent. The cost is ~33%
 * size overhead (uploads are validated to max 5120 KB, so a stored
 * value is at most ~6.8 MB of text).
 *
 * The existing `image` column is kept: for new uploads it holds a
 * generated filename (products/<uuid>.<ext>, no file is written),
 * and for rows created before this migration it still holds the old
 * storage path used as a fallback when serving.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            if (! Schema::hasColumn('product_images', 'image_data')) {
                // longText => text on Postgres/SQLite, longtext on MySQL.
                $table->longText('image_data')->nullable();
            }
            if (! Schema::hasColumn('product_images', 'image_mime')) {
                $table->string('image_mime', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('product_images', 'image_data')) {
                $columns[] = 'image_data';
            }
            if (Schema::hasColumn('product_images', 'image_mime')) {
                $columns[] = 'image_mime';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
