<?php

/*
 * What the Micro calls a donor or a category, matched to the site's own rows. Filled in by hand, once, by
 * the team: a story whose donor or category is not here is not imported, and the page says which one is
 * missing, so nothing is guessed. The names are the Micro's English ones (donor_en, category_en of its
 * view website_story_export), spelled exactly as it spells them; a row of the site is its id.
 *
 *   'donors' => ['Caritas Poland' => 1],
 *   'categories' => ['Sewing and tailoring' => ['type' => 2, 'sub_category' => 14]],
 *
 * The cities need no table: the Micro's city code and governorate decide them (MicroStoryCities).
 */
return [
    /** Micro donor name => donors.id */
    'donors' => [],

    /** Micro category name => the project type (project_types.id) and the sub-category (project_sub_categories.ID) */
    'categories' => [],
];
