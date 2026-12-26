<?php
/**
 * Admin CRUD definitions. Each entity becomes a full list / add / edit / delete screen in the admin panel.
 * Field types: text, textarea, html, image, images, select, multi, lines, number, float, toggle, slug,
 *              email, tel, url, color, icon, datetime
 */

function block_sections(): array
{
    return [
        'hero_chip' => 'Home — hero highlights (3 small chips)',
        'why' => 'Why choose us — reasons',
        'holistic' => 'Home — holistic development checklist',
        'daycare' => 'Daycare highlights',
        'pillar' => 'About — our pillars',
        'value' => 'Why us — values',
        'experience' => 'Why us — the Motherhood experience',
        'admission_step' => 'Admissions — steps',
        'document' => 'Admissions — documents required',
        'franchise_plan' => 'Franchise — investment plans (Extra = price, Text = features one per line)',
        'franchise_support' => 'Franchise — support we give',
        'franchise_step' => 'Franchise — process steps',
        'contact_help' => 'Contact — "We can help with"',
        'career_perk' => 'Careers — why join us',
        'routine' => 'Parents Corner — a day at Motherhood',
        'parent_promise' => 'Parents Corner — how we stay connected',
        'franchise_model' => 'Franchise — models (Text: tagline, description, then points one per line · Extra: investment|space|payback)',
        'franchise_faq' => 'Franchise — FAQs (Title = question, Text = answer)',
    ];
}

function entities(): array
{
    static $e = null;
    if ($e !== null) {
        return $e;
    }
    $statusOpts = array_map(fn($s) => $s['label'], center_statuses());
    $states = array_combine(states_list(), states_list());
    $centerOpts = ['0' => '— Not linked to a school —'];
    foreach (rec_sort(rec_where('centers'), ['name' => 'asc']) as $co) {
        $centerOpts[(string)$co['id']] = $co['name'] . ' (' . $co['state'] . ')';
    }
    $programTitles = [];
    try {
        foreach (rec_sort(rec_where('programs'), ['sort_order' => 'asc', 'id' => 'asc']) as $p) {
            $programTitles[$p['title']] = $p['title'];
        }
    } catch (Throwable $ex) {
    }

    return $e = [
        'centers' => [
            'label' => 'Schools', 'singular' => 'School', 'icon' => 'school', 'table' => 'centers',
            'order' => [[fn($r) => $r['status'] === 'admission_open' ? 0 : 1, 'asc'], 'sort_order' => 'asc', 'name' => 'asc'],
            'title_field' => 'name', 'timestamps' => ['created_at', 'updated_at'],
            'view_url' => fn($r) => url('centers/' . $r['slug']),
            'search' => ['name', 'city', 'state', 'area', 'pincode', 'address'],
            'filters' => ['status' => ['label' => 'Status', 'options' => $statusOpts], 'state' => ['label' => 'State', 'options' => 'distinct']],
            'list' => ['cover_image' => 'image', 'name' => 'title', 'city' => 'location', 'status' => 'center_status', 'is_active' => 'toggle', 'is_featured' => 'toggle', 'sort_order' => 'number'],
            'bulk' => ['status:admission_open' => 'Set Admission Open', 'status:opening_shortly' => 'Set Opening Shortly', 'activate' => 'Show on website', 'deactivate' => 'Hide from website', 'delete' => 'Delete'],
            'sections' => [
                'Basics' => [
                    'name' => ['type' => 'text', 'label' => 'Centre name', 'required' => true, 'help' => 'Short name shown after the brand, e.g. "Bemina, Srinagar" or "Bidar".'],
                    'slug' => ['type' => 'slug', 'label' => 'Web address', 'from' => 'name', 'prefix' => 'centers/', 'help' => 'Leave empty to create it from the name.'],
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => $statusOpts, 'required' => true, 'default' => 'opening_shortly'],
                    'opening_date' => ['type' => 'text', 'label' => 'Opening date (for Opening Shortly)', 'help' => 'Optional, e.g. "April 2027".'],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible on website', 'default' => 1],
                    'is_featured' => ['type' => 'toggle', 'label' => 'Featured (shown first)', 'default' => 0],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'help' => 'Lower numbers appear first.'],
                ],
                'Location & map' => [
                    'area' => ['type' => 'text', 'label' => 'Area / locality'],
                    'city' => ['type' => 'text', 'label' => 'City', 'required' => true],
                    'state' => ['type' => 'select', 'label' => 'State', 'options' => $states, 'required' => true],
                    'pincode' => ['type' => 'text', 'label' => 'Pincode'],
                    'address' => ['type' => 'textarea', 'label' => 'Full address', 'rows' => 2, 'wide' => true],
                    'map_query' => ['type' => 'text', 'label' => 'Map location', 'wide' => true, 'help' => 'What the Google map should search for — an address, a Google Maps place name, or "latitude,longitude". Leave empty to use the address.'],
                    'latitude' => ['type' => 'float', 'label' => 'Latitude', 'help' => 'Used for "Near me" sorting. Right-click the place in Google Maps to copy it.'],
                    'longitude' => ['type' => 'float', 'label' => 'Longitude'],
                ],
                'Contact' => [
                    'phone' => ['type' => 'text', 'label' => 'Phone number(s)', 'help' => 'Several numbers: separate with ||  e.g. 9855702198 || 9855435135. Empty = main admissions number.'],
                    'whatsapp' => ['type' => 'tel', 'label' => 'WhatsApp'],
                    'email' => ['type' => 'email', 'label' => 'School email', 'help' => 'Gets a copy of applications for this school (if switched on in Email Settings).'],
                    'head_name' => ['type' => 'text', 'label' => 'School head'],
                    'capacity' => ['type' => 'text', 'label' => 'Capacity (optional)', 'help' => 'e.g. 60 children'],
                    'timings' => ['type' => 'text', 'label' => 'Timings', 'wide' => true, 'help' => 'e.g. "Mon–Sat, 9 AM – 6 PM". Empty = main visiting hours.'],
                ],
                'Content' => [
                    'short_desc' => ['type' => 'textarea', 'label' => 'Short description (centre card)', 'rows' => 2, 'wide' => true],
                    'description' => ['type' => 'html', 'label' => 'About this centre', 'wide' => true],
                    'programs' => ['type' => 'multi', 'label' => 'Programs offered', 'options' => $programTitles, 'wide' => true],
                    'facilities' => ['type' => 'lines', 'label' => 'Facilities (one per line)', 'wide' => true],
                ],
                'Images' => [
                    'cover_image' => ['type' => 'image', 'label' => 'Main photo', 'wide' => true],
                    'gallery' => ['type' => 'images', 'label' => 'Photo gallery', 'wide' => true],
                ],
                'SEO' => [
                    'meta_title' => ['type' => 'text', 'label' => 'Page title', 'wide' => true, 'help' => 'Optional. Leave empty for an automatic title with city and status.'],
                    'meta_description' => ['type' => 'textarea', 'label' => 'Meta description', 'rows' => 2, 'wide' => true],
                ],
            ],
        ],
        'blogs' => [
            'label' => 'Blog Posts', 'singular' => 'Post', 'icon' => 'book', 'table' => 'blogs',
            'order' => ['published_at' => 'desc', 'id' => 'desc'], 'title_field' => 'title', 'timestamps' => ['created_at', 'updated_at'],
            'view_url' => fn($r) => url('blog/' . $r['slug']),
            'search' => ['title', 'category', 'tags', 'excerpt'],
            'filters' => ['status' => ['label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft']], 'category' => ['label' => 'Category', 'options' => 'distinct']],
            'list' => ['cover_image' => 'image', 'title' => 'title', 'category' => 'text', 'status' => 'pill', 'published_at' => 'date', 'views' => 'number'],
            'bulk' => ['status:published' => 'Publish', 'status:draft' => 'Move to drafts', 'delete' => 'Delete'],
            'sections' => [
                'Post' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'required' => true, 'wide' => true],
                    'slug' => ['type' => 'slug', 'label' => 'Web address', 'from' => 'title', 'prefix' => 'blog/', 'wide' => true],
                    'excerpt' => ['type' => 'textarea', 'label' => 'Short summary', 'rows' => 2, 'wide' => true],
                    'content' => ['type' => 'html', 'label' => 'Content', 'wide' => true, 'tall' => true],
                ],
                'Publishing' => [
                    'status' => ['type' => 'select', 'label' => 'Status', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'default' => 'published'],
                    'published_at' => ['type' => 'datetime', 'label' => 'Publish date', 'default' => 'now'],
                    'category' => ['type' => 'text', 'label' => 'Category', 'datalist' => 'category'],
                    'author' => ['type' => 'text', 'label' => 'Author', 'default' => 'Motherhood Team'],
                    'tags' => ['type' => 'text', 'label' => 'Tags (comma separated)', 'wide' => true],
                    'cover_image' => ['type' => 'image', 'label' => 'Cover image', 'wide' => true],
                ],
                'SEO' => [
                    'meta_title' => ['type' => 'text', 'label' => 'SEO title', 'wide' => true],
                    'meta_description' => ['type' => 'textarea', 'label' => 'Meta description', 'rows' => 2, 'wide' => true],
                ],
            ],
        ],
        'programs' => [
            'label' => 'Programs', 'singular' => 'Program', 'icon' => 'graduation', 'table' => 'programs',
            'order' => ['sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'title', 'view_url' => fn($r) => url('programs') . '#program-' . $r['id'],
            'search' => ['title'],
            'list' => ['color' => 'swatch', 'title' => 'title', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'sections' => [
                'Program' => [
                    'title' => ['type' => 'text', 'label' => 'Name', 'required' => true],
                    'short_desc' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2, 'wide' => true],
                    'description' => ['type' => 'textarea', 'label' => 'Full description', 'rows' => 4, 'wide' => true],
                    'highlights' => ['type' => 'lines', 'label' => 'Highlights (one per line)', 'wide' => true],
                ],
                'Look' => [
                    'icon' => ['type' => 'icon', 'label' => 'Icon', 'default' => 'star'],
                    'color' => ['type' => 'color', 'label' => 'Colour', 'default' => '#7b4dff'],
                    'image' => ['type' => 'image', 'label' => 'Photo (optional — replaces the big icon)', 'wide' => true],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'gallery' => [
            'label' => 'Gallery', 'singular' => 'Photo', 'icon' => 'image', 'table' => 'gallery',
            'order' => ['sort_order' => 'asc', 'id' => 'desc'], 'title_field' => 'title', 'timestamps' => ['created_at'], 'bulk_upload' => true,
            'search' => ['title', 'category'],
            'filters' => ['category' => ['label' => 'Category', 'options' => 'distinct']],
            'list' => ['image' => 'image', 'title' => 'title', 'category' => 'text', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'bulk' => ['activate' => 'Show', 'deactivate' => 'Hide', 'delete' => 'Delete'],
            'sections' => [
                'Photo' => [
                    'image' => ['type' => 'image', 'label' => 'Image', 'required' => true, 'wide' => true],
                    'title' => ['type' => 'text', 'label' => 'Caption'],
                    'category' => ['type' => 'text', 'label' => 'Category', 'datalist' => 'category'],
                    'center_id' => ['type' => 'select', 'label' => 'School (shows on that school\'s page)', 'options' => $centerOpts],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'videos' => [
            'label' => 'Videos', 'singular' => 'Video', 'icon' => 'video', 'table' => 'videos',
            'order' => ['sort_order' => 'asc', 'id' => 'desc'], 'title_field' => 'title', 'timestamps' => ['created_at'],
            'search' => ['title', 'category', 'description'],
            'filters' => ['category' => ['label' => 'Category', 'options' => 'distinct']],
            'list' => ['thumbnail' => 'image', 'title' => 'title', 'category' => 'text', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'bulk' => ['activate' => 'Show', 'deactivate' => 'Hide', 'delete' => 'Delete'],
            'intro' => 'Add a YouTube link (best — fast and free) or upload a short MP4 video. Videos appear on the Photos & Videos page and on the home page.',
            'sections' => [
                'Video' => [
                    'title' => ['type' => 'text', 'label' => 'Title', 'required' => true, 'wide' => true],
                    'youtube' => ['type' => 'url', 'label' => 'YouTube link', 'wide' => true, 'help' => 'Paste any YouTube link, e.g. https://www.youtube.com/watch?v=… or https://youtu.be/…'],
                    'file' => ['type' => 'video', 'label' => 'Or upload a video (MP4 / WEBM)', 'wide' => true],
                    'thumbnail' => ['type' => 'image', 'label' => 'Cover picture (optional — YouTube videos get one automatically)', 'wide' => true],
                    'description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2, 'wide' => true],
                    'category' => ['type' => 'text', 'label' => 'Category', 'datalist' => 'category', 'help' => 'e.g. Annual Day, Classroom, Festivals'],
                    'center_id' => ['type' => 'select', 'label' => 'School', 'options' => $centerOpts],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'awards' => [
            'label' => 'Awards', 'singular' => 'Award', 'icon' => 'trophy', 'table' => 'awards',
            'order' => ['sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'title',
            'search' => ['title', 'awarded_by', 'year'],
            'list' => ['image' => 'image', 'title' => 'title', 'year' => 'text', 'awarded_by' => 'text', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'intro' => 'Awards and recognitions appear in the Awards section on the home and About pages. Add a photo of the trophy or certificate for the best look.',
            'sections' => [
                'Award' => [
                    'title' => ['type' => 'text', 'label' => 'Award name', 'required' => true, 'wide' => true],
                    'awarded_by' => ['type' => 'text', 'label' => 'Given by', 'help' => 'e.g. the organisation or event'],
                    'year' => ['type' => 'text', 'label' => 'Year'],
                    'description' => ['type' => 'textarea', 'label' => 'Short description', 'rows' => 2, 'wide' => true],
                    'image' => ['type' => 'image', 'label' => 'Photo of the trophy / certificate', 'wide' => true],
                    'color' => ['type' => 'color', 'label' => 'Accent colour', 'default' => '#ffb21d'],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'slides' => [
            'label' => 'Home Slides', 'singular' => 'Slide', 'icon' => 'layers', 'table' => 'slides',
            'order' => ['sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'title',
            'search' => ['title', 'highlight', 'text'],
            'list' => ['image' => 'image', 'title' => 'title', 'highlight' => 'text', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'intro' => 'The big sliding banners at the top of the home page. A cut-out photo of a child (transparent PNG / WEBP) looks best. You can type {year} in the badge.',
            'sections' => [
                'Slide' => [
                    'badge' => ['type' => 'text', 'label' => 'Small badge', 'wide' => true],
                    'title' => ['type' => 'text', 'label' => 'Heading (first part)', 'required' => true],
                    'highlight' => ['type' => 'text', 'label' => 'Heading (coloured part)'],
                    'text' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3, 'wide' => true],
                    'image' => ['type' => 'image', 'label' => 'Picture', 'wide' => true],
                    'btn1_text' => ['type' => 'text', 'label' => 'Button 1 text'],
                    'btn1_link' => ['type' => 'text', 'label' => 'Button 1 link', 'help' => 'e.g. admission, centers, franchise, or a full https:// link'],
                    'btn2_text' => ['type' => 'text', 'label' => 'Button 2 text'],
                    'btn2_link' => ['type' => 'text', 'label' => 'Button 2 link'],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'testimonials' => [
            'label' => 'Testimonials', 'singular' => 'Testimonial', 'icon' => 'quote', 'table' => 'testimonials',
            'order' => ['sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'name',
            'search' => ['name', 'message', 'center'],
            'list' => ['photo' => 'image', 'name' => 'title', 'message' => 'excerpt', 'rating' => 'stars', 'is_active' => 'toggle'],
            'sections' => [
                'Review' => [
                    'name' => ['type' => 'text', 'label' => 'Parent name', 'required' => true],
                    'role' => ['type' => 'text', 'label' => 'Description', 'help' => 'e.g. "Parent of a Nursery student"'],
                    'center' => ['type' => 'text', 'label' => 'Centre'],
                    'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => ['5' => '★★★★★', '4' => '★★★★', '3' => '★★★'], 'default' => '5'],
                    'message' => ['type' => 'textarea', 'label' => 'Review', 'required' => true, 'rows' => 4, 'wide' => true],
                    'photo' => ['type' => 'image', 'label' => 'Photo (optional)', 'wide' => true],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'faqs' => [
            'label' => 'FAQs', 'singular' => 'FAQ', 'icon' => 'help', 'table' => 'faqs',
            'order' => ['sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'question',
            'search' => ['question', 'answer'],
            'list' => ['question' => 'title', 'answer' => 'excerpt', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'sections' => [
                'Question' => [
                    'question' => ['type' => 'text', 'label' => 'Question', 'required' => true, 'wide' => true],
                    'answer' => ['type' => 'textarea', 'label' => 'Answer', 'required' => true, 'rows' => 4, 'wide' => true],
                    'category' => ['type' => 'text', 'label' => 'Category', 'default' => 'General'],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
        'blocks' => [
            'label' => 'Page Sections', 'singular' => 'Item', 'icon' => 'layers', 'table' => 'blocks',
            'order' => ['section' => 'asc', 'sort_order' => 'asc', 'id' => 'asc'], 'title_field' => 'title',
            'search' => ['title', 'body'],
            'filters' => ['section' => ['label' => 'Section', 'options' => block_sections()]],
            'list' => ['color' => 'swatch', 'title' => 'title', 'section' => 'section', 'is_active' => 'toggle', 'sort_order' => 'number'],
            'intro' => 'Small lists used across the website — highlights, statistics, steps, franchise plans and more. Pick a section in the filter to edit one list.',
            'sections' => [
                'Item' => [
                    'section' => ['type' => 'select', 'label' => 'Section', 'options' => block_sections(), 'required' => true, 'wide' => true],
                    'title' => ['type' => 'text', 'label' => 'Title', 'required' => true, 'wide' => true],
                    'body' => ['type' => 'textarea', 'label' => 'Text', 'rows' => 3, 'wide' => true],
                    'extra' => ['type' => 'text', 'label' => 'Extra (price for franchise plans)'],
                    'icon' => ['type' => 'icon', 'label' => 'Icon', 'default' => 'star'],
                    'color' => ['type' => 'color', 'label' => 'Colour', 'default' => '#7b4dff'],
                    'link' => ['type' => 'text', 'label' => 'Link (optional)'],
                    'is_active' => ['type' => 'toggle', 'label' => 'Visible', 'default' => 1],
                    'sort_order' => ['type' => 'number', 'label' => 'Sort order', 'default' => 0],
                ],
            ],
        ],
    ];
}

function entity_fields(array $ent): array
{
    $all = [];
    foreach ($ent['sections'] as $fields) {
        $all += $fields;
    }
    return $all;
}
