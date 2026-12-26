<?php
/**
 * Starter content taken from motherhoodpreschoolanddaycare.com plus the 10 centres.
 * Everything here can be edited or deleted from the admin panel.
 */

function seed_database(): void
{
    $now = now();

    /* ------------------------------------------------ centres */
    seed_centers($now);

    /* ------------------------------------------------ programs */
    $programs = [
        ['Play Group', '', 'A joyful beginning filled with sensory play, comfort, and gentle social discovery.',
            'Helping little ones settle in and feel at ease away from home through sensory play, movement, music and rhythm, and joyful daily routines.',
            "Comfort-led settling\nEarly social confidence\nSensory play\nMusic & rhythm", 'blocks', '#ff7849'],
        ['Nursery', '', 'Learning colours, sounds, numbers, and letters through hands-on play.',
            'Hands-on learning where children recognise patterns, sounds, colours, numbers and routines through play.',
            "Phonics readiness\nCreative expression\nGroup participation\nConfidence building", 'palette', '#ffb21d'],
        ['Lower Kindergarten', '', 'Building confidence, self-expression, and early academic readiness.',
            'Language, numbers, storytelling and art — with structured yet warm, child-centred support.',
            "Early reading readiness\nConceptual learning\nCreative thinking\nIndependent habits", 'book', '#7b4dff'],
        ['Upper Kindergarten', '', 'Preparing children for formal schooling with independence, curiosity, and foundational skills.',
            'Getting ready for primary school by building focus, numeracy, language and self-expression.',
            "School readiness\nLanguage confidence\nNumeracy foundations\nExpression & focus", 'graduation', '#27b6f5'],
        ['Daycare', '', 'Preschool warmth with daycare comfort — a soft extension of home.',
            'Safe supervision, a comforting routine, time to play and rest, and peace of mind for parents through the working day.',
            "Safe supervision\nComforting routine\nPlay & rest\nPeace of mind for parents", 'heart', '#ff4f9a'],
    ];
    $progImages = ['assets/img/prog-playgroup.svg', 'assets/img/prog-nursery.svg', 'assets/img/prog-lkg.svg', 'assets/img/prog-ukg.svg', 'assets/img/prog-daycare.svg'];
    foreach ($programs as $i => [$t, $age, $short, $desc, $hl, $ic, $col]) {
        rec_insert('programs', ['title' => $t, 'age_range' => $age, 'short_desc' => $short, 'description' => $desc,
            'highlights' => $hl, 'icon' => $ic, 'color' => $col, 'image' => $progImages[$i] ?? '', 'sort_order' => $i + 1, 'is_active' => 1]);
    }

    /* ------------------------------------------------ blocks (all small lists on the site) */
    $blocks = [
        'hero_chip' => [
            ['Safe Environment', '', 'shield-check', '#7bd35a'],
            ['Caring Teachers', '', 'users', '#27b6f5'],
            ['Joyful Learning', '', 'sparkles', '#ff7849'],
        ],
        'why' => [
            ['Emotionally Nurturing Care', 'Emotional comfort is valued as much as learning — every child feels secure and seen.', 'heart', '#ff4f9a'],
            ['Safe & Supported Environment', 'Careful supervision, caring teachers and secure, child-friendly spaces.', 'shield-check', '#7bd35a'],
            ['Learning Through Joy', 'Play-led exploration, language and creativity built into every routine.', 'sparkles', '#ff7849'],
            ['School Readiness', 'Focus, numeracy, language and independence for a confident start at big school.', 'graduation', '#27b6f5'],
            ['Parent Partnership', 'We work closely with families for continuity between home and school.', 'users', '#ffb21d'],
        ],
        'holistic' => [
            ['Self-Discovery', '', 'check', ''], ['Motor Skills', '', 'check', ''],
            ['Language & Communication', '', 'check', ''], ['Creativity & Imagination', '', 'check', ''],
            ['Social Confidence', '', 'check', ''], ['Emotional Well-being', '', 'check', ''],
        ],
        'daycare' => [
            ['Safe Supervision', 'Attentive caregivers watching over every moment.', 'shield', '#7bd35a'],
            ['Comforting Routine', 'Predictable, gentle days that help children feel settled.', 'clock', '#27b6f5'],
            ['Play & Rest', 'A healthy balance of active play and quiet rest time.', 'bed', '#ff7849'],
            ['Peace of Mind', 'Parents can work knowing their child is loved and cared for.', 'heart', '#ff4f9a'],
        ],
        'pillar' => [
            ['Motherly Care', 'Emotional comfort valued as much as learning.', 'heart', '#ff4f9a'],
            ['Purposeful Learning', 'Play-led exploration, language, creativity and school readiness built into routines.', 'bulb', '#ffb21d'],
            ['Safe Environment', 'Supervision, caring teachers and secure spaces.', 'shield-check', '#7bd35a'],
            ['Family Partnership', 'Close work with parents for continuity between home and school.', 'users', '#27b6f5'],
        ],
        'value' => [
            ['Safety', 'Secure spaces and caring supervision.', 'shield', '#7bd35a'],
            ['Affection', 'Warmth in every interaction.', 'heart', '#ff4f9a'],
            ['Confidence', 'Growing through comfort.', 'star', '#ffb21d'],
            ['Joy', 'Learning that children love.', 'smile', '#27b6f5'],
        ],
        'experience' => [
            ['Children feel emotionally secure and are treated as individuals.', '', 'check', ''],
            ['Staff interactions are warm, and learning has a clear purpose.', '', 'check', ''],
            ['Children are eager to come back the next day.', '', 'check', ''],
            ['Confidence grows through comfort.', '', 'check', ''],
        ],
        'admission_step' => [
            ['Share your enquiry', 'Submit your child\'s and parent\'s details so our team can guide you.', 'message', '#ff4f9a'],
            ['Schedule a visit', 'Tour the campus, see the environment and meet our staff.', 'calendar', '#ffb21d'],
            ['Interaction & fit', 'We learn about your child\'s needs and help you choose the right start.', 'smile', '#27b6f5'],
            ['Begin the journey', 'Complete the formalities and join the Motherhood family.', 'rocket', '#7bd35a'],
        ],
        'document' => [
            ['Child\'s birth certificate', '', 'file-text', ''], ['Passport-size photos', '', 'image', ''],
            ['Parent ID & address proof', '', 'user', ''], ['Medical details (if applicable)', '', 'heart', ''],
        ],
        'franchise_plan' => [
            ['Playway', "Play-based early-years format\nComplete setup, branding & curriculum\nTeacher training & launch support\n360° marketing support", 'blocks', '#ff7849', '₹5 – 6 Lakh'],
            ['Montessori', "Montessori-inspired learning format\nComplete setup, branding & curriculum\nTeacher training & launch support\n360° marketing support", 'sparkles', '#7b4dff', '₹6 – 7 Lakh'],
        ],
        'franchise_support' => [
            ['Setup, Branding & Launch', 'Complete setup, branding, curriculum and launch support for your centre.', 'rocket', '#ff7849'],
            ['360° Marketing', 'End-to-end marketing and branding support to fill your first batch.', 'megaphone', '#ff4f9a'],
            ['Teacher Training', 'Comprehensive training so your team delivers the Motherhood experience.', 'graduation', '#27b6f5'],
            ['Operational Handholding', 'Guidance at every step — from setup to your first batch.', 'handshake', '#7bd35a'],
            ['Admission Support', 'Help with enquiries, counselling and admissions.', 'users', '#ffb21d'],
            ['Zero Royalty', 'One-time setup fee. No monthly royalty — you keep what you earn.', 'percent', '#7b4dff'],
        ],
        'franchise_step' => [
            ['Enquire', 'Fill in the form to receive our franchise brochure.', 'message', ''],
            ['Discuss', 'Talk to our team about your city, property and budget.', 'users', ''],
            ['Set up', 'We help with setup, branding, curriculum and hiring.', 'school', ''],
            ['Launch', 'Training, marketing and admissions support for your first batch.', 'rocket', ''],
        ],
        'contact_help' => [
            ['Programs', '', 'book', '#7b4dff'], ['Daycare', '', 'heart', '#ff4f9a'],
            ['Admissions', '', 'graduation', '#27b6f5'], ['Campus Visits', '', 'map-pin', '#7bd35a'],
        ],
        'career_perk' => [
            ['A warm, caring team', 'Work with people who put children first.', 'heart', '#ff4f9a'],
            ['Training & growth', 'Learn and grow in early-childhood education.', 'trending-up', '#27b6f5'],
            ['Meaningful work', 'Help little learners take their first big steps.', 'sparkles', '#ffb21d'],
            ['Centres across India', 'Opportunities in a growing preschool network.', 'globe', '#7bd35a'],
        ],
    ];
    foreach ($blocks as $section => $items) {
        foreach ($items as $i => $b) {
            rec_insert('blocks', ['section' => $section, 'title' => $b[0], 'body' => $b[1], 'icon' => $b[2], 'color' => $b[3],
                'extra' => $b[4] ?? '', 'image' => '', 'link' => '', 'sort_order' => $i + 1, 'is_active' => 1]);
        }
    }

    /* ------------------------------------------------ FAQs */
    $faqs = [
        ['Which programs do you offer?', 'We offer Play Group, Nursery, Lower Kindergarten and Upper Kindergarten, along with our daycare program. Our team will help you choose the right class for your child.'],
        ['What curriculum do you follow?', 'Our learning is Montessori-inspired and play-led. Children build language, numeracy, creativity, motor skills and school readiness through hands-on activities and gentle, intentional routines.'],
        ['How do you ensure safety and security?', 'Children are cared for under close supervision by caring teachers in secure, child-friendly spaces. We encourage every family to visit a centre and see our environment first-hand.'],
        ['What are the school timings?', 'Timings vary by centre and program. Our office timings are Monday to Saturday, 10 AM to 7 PM. Please contact your nearest centre for exact preschool and daycare timings.'],
        ['How do you maintain hygiene?', 'Clean classrooms and play areas and healthy everyday habits such as hand-washing are part of our daily routine. You are welcome to see this for yourself during a campus visit.'],
        ['How will I stay updated about my child?', 'We believe in close partnership with parents. Our teachers keep you informed about your child\'s day, progress and milestones so there is continuity between home and school.'],
        ['What is the admission process?', 'Share your enquiry, schedule a campus visit, meet our team for a short interaction, then complete the formalities. Our team will guide you at every step.'],
        ['Do you celebrate festivals and special days?', 'Yes! Festivals and special days are a joyful part of our calendar, helping children learn about culture, traditions and togetherness.'],
        ['How can I schedule a school visit?', 'Fill in the enquiry form on our Admissions or Contact page, call us, or message us on WhatsApp — we will arrange a convenient time for you.'],
    ];
    foreach ($faqs as $i => [$qq, $a]) {
        rec_insert('faqs', ['question' => $qq, 'answer' => $a, 'category' => 'General', 'sort_order' => $i + 1, 'is_active' => 1]);
    }

    /* ------------------------------------------------ gallery (placeholder illustrations — replace with real photos) */
    $gallery = [
        ['Building blocks', 'assets/img/scene-blocks.svg', 'Classroom'],
        ['Art & colours', 'assets/img/scene-art.svg', 'Activities'],
        ['Playtime outdoors', 'assets/img/scene-play.svg', 'Play'],
        ['Story time', 'assets/img/scene-books.svg', 'Activities'],
        ['Music & rhythm', 'assets/img/scene-music.svg', 'Activities'],
        ['Rest & nap time', 'assets/img/scene-daycare.svg', 'Daycare'],
    ];
    foreach ($gallery as $i => [$t, $img, $cat]) {
        rec_insert('gallery', ['title' => $t, 'image' => $img, 'category' => $cat, 'sort_order' => $i + 1, 'is_active' => 1, 'created_at' => $now]);
    }

    /* ------------------------------------------------ testimonial example (hidden until replaced with a real review) */
    rec_insert('testimonials', ['name' => 'Parent name', 'role' => 'Parent of a Nursery student', 'message' => 'Replace this example with a real review from a Motherhood parent, then switch it to Visible.',
        'rating' => 5, 'photo' => '', 'center' => '', 'sort_order' => 1, 'is_active' => 0]);

    /* ------------------------------------------------ blog posts */
    $posts = [
        ['Why Play-Based Learning Matters in the Early Years', 'Learning', 'assets/img/scene-blocks.svg',
            'Play is how young children make sense of the world. Here is why a play-led classroom builds stronger foundations than early worksheets.',
            '<p>For a young child, play is serious work. Stacking blocks, pouring water, singing rhymes and pretending to run a shop are how children test ideas, build vocabulary and learn to get along with others.</p><h2>What children learn through play</h2><ul><li><strong>Language:</strong> describing, asking, negotiating and storytelling during play grows vocabulary naturally.</li><li><strong>Early maths:</strong> sorting, counting, comparing sizes and spotting patterns are all part of everyday play.</li><li><strong>Motor skills:</strong> threading beads, drawing and climbing strengthen the small and large muscles children need for writing and sport.</li><li><strong>Social and emotional skills:</strong> taking turns, sharing and handling small disappointments build confidence and empathy.</li></ul><h2>Play with purpose</h2><p>Play-based learning does not mean "anything goes". In a Montessori-inspired classroom, teachers carefully prepare the environment, choose materials with a clear learning goal and gently guide children as they explore. The result is learning that feels natural — and sticks.</p><h2>How parents can help at home</h2><p>Keep simple, open-ended toys within reach, read together every day, and let your child help with small household tasks. Ask open questions like "What do you think will happen?" and give them time to find answers on their own.</p><p>At Motherhood, every program — from Play Group to Upper Kindergarten — is built around joyful, hands-on exploration, so children grow in confidence through comfort.</p>'],
        ['Preparing Your Child for Their First Day at Preschool', 'Parenting', 'assets/img/scene-play.svg',
            'A few simple steps in the weeks before school can turn first-day nerves into excitement — for your child and for you.',
            '<p>The first day of preschool is a big milestone. It is normal for children — and parents — to feel a mix of excitement and nervousness. A little preparation goes a long way.</p><h2>In the weeks before</h2><ul><li><strong>Talk about school positively.</strong> Share what they will do: play, paint, sing and make new friends.</li><li><strong>Visit together.</strong> A campus visit helps the new place feel familiar.</li><li><strong>Practise the routine.</strong> Shift wake-up, meal and nap times gradually to match the school day.</li><li><strong>Build small independence skills</strong> like opening a lunch box, washing hands and putting on shoes.</li></ul><h2>On the day</h2><p>Keep the morning calm and unhurried. Say a short, warm goodbye and tell your child when you will be back — then keep that promise. Long or repeated goodbyes can make separation harder.</p><h2>The first few weeks</h2><p>Some tears are completely normal and usually settle within a few days to a couple of weeks. Stay in touch with the teachers, celebrate small wins at home, and give your child extra cuddles and rest after school.</p><p>Our Play Group program is designed for comfort-led settling, helping little ones feel at ease away from home at their own pace.</p>'],
        ['How to Choose the Right Preschool for Your Child', 'Admissions', 'assets/img/scene-art.svg',
            'Safety, warmth, learning approach and communication — a practical checklist for parents visiting preschools.',
            '<p>Choosing a preschool is one of the first big decisions you make for your child\'s education. Beyond the brochure, here is what to look for when you visit.</p><h2>1. Warmth and emotional safety</h2><p>Watch how teachers speak to children. Do they kneel to the child\'s level, use gentle voices and comfort children who are upset? Children learn best when they feel secure.</p><h2>2. A clear learning approach</h2><p>Ask how a typical day is planned. A good preschool balances free play with guided activities that build language, numeracy, creativity and motor skills.</p><h2>3. Safety and hygiene</h2><p>Look at supervision, entry and exit arrangements, clean classrooms and washrooms, and child-safe furniture and play areas.</p><h2>4. Communication with parents</h2><p>Find out how the school shares updates about your child\'s day and progress, and how easy it is to reach the teachers.</p><h2>5. Convenience</h2><p>Consider distance from home or work, timings, and whether daycare is available if you need it.</p><p>The best way to decide is to visit. You are always welcome to book a campus visit at your nearest Motherhood centre.</p>'],
    ];
    foreach ($posts as $i => [$t, $cat, $img, $exc, $content]) {
        $date = date('Y-m-d H:i:s', strtotime('-' . (($i * 9) + 2) . ' days'));
        rec_insert('blogs', ['title' => $t, 'slug' => slugify($t), 'excerpt' => $exc, 'content' => $content,
            'cover_image' => $img, 'author' => 'Motherhood Team', 'category' => $cat, 'tags' => '',
            'status' => 'published', 'published_at' => $date, 'meta_title' => '', 'meta_description' => '',
            'views' => 0, 'created_at' => $date, 'updated_at' => $date]);
    }
}

/** The official centre list (December 2026). */
function centers_seed_list(): array
{
    // name, slug, area, city, state, status, latitude, longitude (approximate — edit in admin for exact pins)
    return [
        ['Bemina, Srinagar', 'srinagar', 'Bemina', 'Srinagar', 'Jammu & Kashmir', 'admission_open', 34.0790, 74.7700],
        ['Green Park Colony, Patiala', 'patiala', 'Green Park Colony', 'Patiala', 'Punjab', 'admission_open', 30.3483, 76.3803],
        ['Patna', 'patna', '', 'Patna', 'Bihar', 'opening_shortly', 25.5941, 85.1376],
        ['Talab Tillo, Jammu', 'talab-tillo', 'Talab Tillo', 'Jammu', 'Jammu & Kashmir', 'opening_shortly', 32.7380, 74.8480],
        ['Wangipora Bala, Sumbal Sonawari', 'wangipora-bala-sumbal', 'Wangipora Bala', 'Sumbal Sonawari', 'Jammu & Kashmir', 'opening_shortly', 34.2310, 74.6470],
        ['Channapatna', 'channapatna', '', 'Channapatna', 'Karnataka', 'opening_shortly', 12.6518, 77.2089],
        ['Bidar', 'bidar', '', 'Bidar', 'Karnataka', 'opening_shortly', 17.9104, 77.5199],
        ['Bhubaneswar', 'bhubaneswar', '', 'Bhubaneswar', 'Odisha', 'opening_shortly', 20.2961, 85.8245],
        ['Rourkela', 'rourkela', '', 'Rourkela', 'Odisha', 'opening_shortly', 22.2604, 84.8536],
        ['Muzaffarnagar', 'muzaffarnagar', '', 'Muzaffarnagar', 'Uttar Pradesh', 'opening_shortly', 29.4727, 77.7085],
    ];
}

/** Write the centre list (replaces all centres). */
function seed_centers(string $now): void
{
    $programNames = "Play Group\nNursery\nLower Kindergarten\nUpper Kindergarten\nDaycare";
    $rows = [];
    foreach (centers_seed_list() as $i => [$name, $slug, $area, $city, $state, $status, $lat, $lng]) {
        $place = $area !== '' ? $area . ', ' . $city : $city;
        $open = $status === 'admission_open';
        $rows[] = rec_normalize('centers', [
            'id' => $i + 1, 'name' => $name, 'slug' => $slug, 'city' => $city, 'area' => $area, 'state' => $state,
            'status' => $status,
            'short_desc' => $open
                ? "Admissions are open at Motherhood {$place}. Visit the campus, meet our team and find a warm, joyful start for your little one."
                : "Motherhood is coming soon to {$place}. Pre-register now and be the first to hear when admissions begin.",
            'description' => $open
                ? "<p>Motherhood Preschool &amp; Daycare in {$place} brings Montessori-inspired, play-led learning and motherly care to families in {$state}.</p><p>Children learn through sensory play, music, stories, art and gentle routines that build confidence, independence and school readiness — while parents enjoy peace of mind with our daycare.</p><p>Book a campus visit to see the environment, meet the team and find the right program for your child.</p>"
                : "<p>A new Motherhood Preschool &amp; Daycare is opening shortly in {$place}, {$state}.</p><p>Families in the area will soon have a warm, nurturing Montessori-inspired space for little learners — with Play Group, Nursery, Lower Kindergarten, Upper Kindergarten and Daycare.</p><p>Pre-register your interest below and our team will contact you as soon as admissions open.</p>",
            'programs' => $programNames, 'map_query' => $place . ', ' . $state,
            'latitude' => $lat, 'longitude' => $lng,
            'is_active' => 1, 'is_featured' => $open ? 1 : 0, 'sort_order' => $i + 1,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
    foreach ($rows as $i => $r) {
        $rows[$i] = array_merge($r, ['phone' => '8929296266'], school_contact_details()[$r['slug']] ?? []);
    }
    table_save('centers', $rows);
}

/** Phone numbers and addresses from the official sheet. */
function school_contact_details(): array
{
    return [
        'srinagar' => ['phone' => '9622301892', 'pincode' => '190018', 'address' => '9 A, Usmanabad - Sector 1, Bemina, Srinagar - 190018', 'map_query' => 'Usmanabad Sector 1, Bemina, Srinagar 190018'],
        'patiala' => ['phone' => '9855702198 || 9855435135', 'pincode' => '147001', 'address' => '106 - Green Park Colony, Sirhind Road, Near Autoways Workshop, Patiala, Punjab - 147001', 'map_query' => 'Green Park Colony, Sirhind Road, Patiala 147001'],
    ];
}

/** Starter home-page slides using the Motherhood photos. */
function seed_slides(): void
{
    $slides = [
        ['Admissions Open {session}', 'Where every child', 'finds their rhythm.', "A warm, nurturing Montessori space where your little one learns through play, builds confidence, and discovers the joy of curiosity — wrapped in a mother's love.", 'assets/img/kid-jump.webp', 'Apply Now', 'admission', 'Find a School', 'centers'],
        ['Play Group · Nursery · LKG · UKG', 'Learning that feels', 'like play.', 'Montessori-inspired, play-led learning where children speak, move, imagine, create and discover at their own pace.', 'assets/img/kid-boy-point.webp', 'Explore Programs', 'programs', 'Apply Now', 'admission'],
        ['Care+ Daycare', 'A soft extension', 'of home.', 'Safe supervision, a comforting routine, time to play and rest — and peace of mind for working parents.', 'assets/img/kid-girl-stand.webp', 'Ask About Daycare', 'contact', 'Our Schools', 'centers'],
        ['Zero Royalty Franchise', 'Bring Motherhood', 'to your city.', 'Partner with a trusted preschool brand. One-time setup fee, complete support from setup to your first batch.', 'assets/img/kid-boy-arms.webp', 'Franchise Enquiry', 'franchise', 'Learn More', 'franchise'],
    ];
    $rows = [];
    foreach ($slides as $i => $s) {
        $rows[] = rec_normalize('slides', ['id' => $i + 1, 'badge' => $s[0], 'title' => $s[1], 'highlight' => $s[2], 'text' => $s[3], 'image' => $s[4],
            'btn1_text' => $s[5], 'btn1_link' => $s[6], 'btn2_text' => $s[7], 'btn2_link' => $s[8], 'sort_order' => $i + 1, 'is_active' => 1]);
    }
    table_save('slides', $rows);
}

/** Extra page lists added in the December 2026 update (parents corner, franchise models). */
function seed_upgrade_blocks(): void
{
    $have = array_unique(array_column(rec_where('blocks'), 'section'));
    $add = [
        'routine' => [
            ['Warm welcome', 'A smile at the door, settling in and free play to start the day happily.', 'smile', '#ff4f9a'],
            ['Circle time', 'Songs, greetings, the weather and the day ahead — together as a group.', 'music', '#ffb21d'],
            ['Learning activities', 'Montessori-inspired, hands-on work with language, numbers and the senses.', 'blocks', '#7b4dff'],
            ['Healthy snack', 'Washing hands, sharing and good table habits.', 'apple', '#7bd35a'],
            ['Outdoor & active play', 'Running, climbing and movement games for strong bodies.', 'sun', '#27b6f5'],
            ['Art, music & stories', 'Painting, rhymes, puppets and story time for imagination.', 'palette', '#ff7849'],
            ['Goodbye & sharing', 'A calm wind-down and a happy goodbye — or Care+ daycare for the afternoon.', 'heart', '#ff4f9a'],
        ],
        'parent_promise' => [
            ['Regular updates', 'Teachers keep you informed about your child\'s day, progress and milestones.', 'message', '#27b6f5'],
            ['Parent-teacher meetings', 'Time to talk about how your child is growing and what comes next.', 'users', '#7b4dff'],
            ['Celebrations together', 'Festivals, special days and events where families are welcome.', 'sparkles', '#ffb21d'],
            ['Always reachable', 'Call, WhatsApp or visit — we are happy to help.', 'phone', '#7bd35a'],
        ],
        'franchise_model' => [
            ['Preschool Franchise', "Play Group · Nursery · LKG · UKG\nRun a full Motherhood preschool with our Montessori-inspired curriculum, trained teachers and warm, colourful classrooms.\nMontessori-inspired early years curriculum\nClassroom design & branding support\nTeacher recruitment & training\nAdmission & marketing campaigns", 'school', '#7b4dff', 'Playway ₹5 – 6 Lakh · Montessori ₹6 – 7 Lakh|Our team helps you check your property|High ROI*'],
            ['Daycare Franchise', "Care+ · Full-day care for working parents\nStart a safe, loving daycare with a comforting routine, play and rest — on its own or alongside a preschool.\nDaily routine & activity plans\nCaregiver training & safety practices\nParent communication support\nMarketing support for working parents", 'heart', '#ff4f9a', 'Ask our team|Our team helps you check your property|Ask our team'],
        ],
        'franchise_faq' => [
            ['Do I need a teaching background?', 'No. Our team trains you and your staff. A love for children and a good location matter most.', 'help', ''],
            ['Is there a monthly royalty?', 'No. Motherhood follows a zero royalty model — you pay a one-time setup fee.', 'help', ''],
            ['How much space do I need?', 'It depends on the model — see the space shown for each model above. Our team will help you check your property.', 'help', ''],
            ['Can I run both a preschool and a daycare?', 'Yes. Many partners start with one and add the other, or run both from the same centre.', 'help', ''],
        ],
    ];
    foreach ($add as $section => $items) {
        if (in_array($section, $have, true)) {
            continue;
        }
        foreach ($items as $i => $b) {
            rec_insert('blocks', ['section' => $section, 'title' => $b[0], 'body' => $b[1], 'icon' => $b[2], 'color' => $b[3],
                'extra' => $b[4] ?? '', 'sort_order' => $i + 1, 'is_active' => 1]);
        }
    }
}

/** Seed tables that were added after the first release (runs once per table). */
function seed_new_tables(): void
{
    if (!is_file(store_file('slides'))) {
        seed_slides();
        seed_upgrade_blocks();
    }
    foreach (['videos', 'awards'] as $t) {
        if (!is_file(store_file($t))) {
            table_save($t, []);
        }
    }
}
