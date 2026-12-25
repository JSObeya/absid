<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Page::sitePageDefinitions() as $sitePage) {
            Page::firstOrCreate(
                ['slug' => $sitePage['slug']],
                [
                    'title' => $sitePage['title'],
                    'excerpt' => $sitePage['excerpt'],
                    'body' => $sitePage['body'],
                    'meta_title' => $sitePage['meta_title'],
                    'meta_description' => $sitePage['meta_description'],
                    'status' => 'published',
                    'published_at' => now(),
                    'is_system_page' => true,
                    'indexable' => true,
                ]
            );
        }
    }

    public function down(): void
    {
        // Additive data migration: preserve admin-edited site pages on rollback.
    }
};
