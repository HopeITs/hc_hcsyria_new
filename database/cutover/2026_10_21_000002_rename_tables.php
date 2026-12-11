<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/*
 * Cutover step 2 of 3: plural snake_case names, pivots named after the two
 * tables they join, and the *_english tables named for what they hold (the
 * only copy of each text, now that French is gone).
 *
 * Renaming keeps rows, indexes and foreign keys. Column names are unchanged.
 */
return new class extends Migration
{
    private const RENAMES = [
        'age' => 'ages',
        'category' => 'project_categories',
        'subcategory' => 'project_sub_categories',
        'projecttype' => 'project_types',
        'profile' => 'team_members',
        'backgrounds' => 'covers',
        'familypartners' => 'family_partners',
        'studyzonecenters' => 'study_zone_centers',
        'rootsofhope' => 'roots_of_hope',
        'initiatives_english' => 'initiative_contents',
        'news_english' => 'news_contents',
        'projects_english' => 'project_contents',
        'successes_english' => 'success_contents',
        'testimonies_english' => 'testimony_contents',
        'initiatives_donors' => 'initiative_donors',
        'projects_donors' => 'project_donors',
        'initiatives_images' => 'initiative_images',
        'initiatives_images_rehabilitation' => 'initiative_rehabilitation_images',
        'hope_projects_media' => 'hope_project_media',
        'users_roles' => 'role_user',
        'users_permissions' => 'permission_user',
        'users_places' => 'place_user',
        'users_centers' => 'study_zone_center_user',
    ];

    /*
     * Each rename is written out with its names, rather than as a loop over RENAMES, so
     * that Larastan, which reads the migrations to learn each model's columns, can follow
     * it. tests/Feature/CutoverRenamesTest.php keeps these and RENAMES the same.
     */
    public function up(): void
    {
        if ($this->due('age', 'ages')) {
            Schema::rename('age', 'ages');
        }

        if ($this->due('category', 'project_categories')) {
            Schema::rename('category', 'project_categories');
        }

        if ($this->due('subcategory', 'project_sub_categories')) {
            Schema::rename('subcategory', 'project_sub_categories');
        }

        if ($this->due('projecttype', 'project_types')) {
            Schema::rename('projecttype', 'project_types');
        }

        if ($this->due('profile', 'team_members')) {
            Schema::rename('profile', 'team_members');
        }

        if ($this->due('backgrounds', 'covers')) {
            Schema::rename('backgrounds', 'covers');
        }

        if ($this->due('familypartners', 'family_partners')) {
            Schema::rename('familypartners', 'family_partners');
        }

        if ($this->due('studyzonecenters', 'study_zone_centers')) {
            Schema::rename('studyzonecenters', 'study_zone_centers');
        }

        if ($this->due('rootsofhope', 'roots_of_hope')) {
            Schema::rename('rootsofhope', 'roots_of_hope');
        }

        if ($this->due('initiatives_english', 'initiative_contents')) {
            Schema::rename('initiatives_english', 'initiative_contents');
        }

        if ($this->due('news_english', 'news_contents')) {
            Schema::rename('news_english', 'news_contents');
        }

        if ($this->due('projects_english', 'project_contents')) {
            Schema::rename('projects_english', 'project_contents');
        }

        if ($this->due('successes_english', 'success_contents')) {
            Schema::rename('successes_english', 'success_contents');
        }

        if ($this->due('testimonies_english', 'testimony_contents')) {
            Schema::rename('testimonies_english', 'testimony_contents');
        }

        if ($this->due('initiatives_donors', 'initiative_donors')) {
            Schema::rename('initiatives_donors', 'initiative_donors');
        }

        if ($this->due('projects_donors', 'project_donors')) {
            Schema::rename('projects_donors', 'project_donors');
        }

        if ($this->due('initiatives_images', 'initiative_images')) {
            Schema::rename('initiatives_images', 'initiative_images');
        }

        if ($this->due('initiatives_images_rehabilitation', 'initiative_rehabilitation_images')) {
            Schema::rename('initiatives_images_rehabilitation', 'initiative_rehabilitation_images');
        }

        if ($this->due('hope_projects_media', 'hope_project_media')) {
            Schema::rename('hope_projects_media', 'hope_project_media');
        }

        if ($this->due('users_roles', 'role_user')) {
            Schema::rename('users_roles', 'role_user');
        }

        if ($this->due('users_permissions', 'permission_user')) {
            Schema::rename('users_permissions', 'permission_user');
        }

        if ($this->due('users_places', 'place_user')) {
            Schema::rename('users_places', 'place_user');
        }

        if ($this->due('users_centers', 'study_zone_center_user')) {
            Schema::rename('users_centers', 'study_zone_center_user');
        }
    }

    /** A table not yet renamed: the old one is there and the new one is not. */
    private function due(string $old, string $new): bool
    {
        return Schema::hasTable($old) && ! Schema::hasTable($new);
    }

    public function down(): void
    {
        foreach (array_reverse(self::RENAMES, true) as $old => $new) {
            if (Schema::hasTable($new) && ! Schema::hasTable($old)) {
                Schema::rename($new, $old);
            }
        }
    }
};
