# Motherhood Preschool & Daycare — Website + Admin Panel

PHP 8 · HTML · CSS · JavaScript · **MySQL / MariaDB** (`database/motherhood.sql`). No frameworks and no build step.
It can also run without a database: leave `db → name` empty in `config.php`, and content is then kept as protected files in `/data`.
Fonts: **Outfit** for headings and **Plus Jakarta Sans** for body text.

## What's inside
**Public website**
- Home, About, Programs, Why Us, Admissions, Our Centres, a page for each centre, Franchise, Blog, Blog posts, Careers, Contact, Privacy policy, 404 page and sitemap.xml
- **Centre finder** that searches by city, area, state or pincode. It can filter by *Admission Open* / *Opening Shortly* / state, sort A–Z, by state or by newest, and has a **"Near me"** button that sorts centres by distance. A live map panel sits next to the results.
- **Every centre page has its own Google map**, a Get Directions button, quick facts, programs, facilities, a gallery, a Book a Visit / Pre-register form, WhatsApp, and SEO tags with the city and status in the page title.
- Light and dark mode plus 4 colour themes (Purple, Ocean, Berry, Forest), scroll animations, floating decorations, counters, carousels, a photo lightbox and a WhatsApp button
- Forms: Admission, Centre pre-registration, Franchise, Contact and Careers. They include spam protection and CSRF security.

**Admin panel** (`/admin`): every admin has full access
- Dashboard with stats, an enquiries chart, and a one-click **Open / Soon switch for every centre**
- **Centres**: add, edit, delete, duplicate, bulk actions. Status (Admission Open / Opening Shortly), address, map location, latitude/longitude, phone, timings, programs, facilities, cover photo, photo gallery and SEO.
- **Enquiries inbox**: admission, franchise, contact and career enquiries. Filters, status tracking, private notes, call and WhatsApp buttons, CSV export.
- **Blog** with a visual editor (headings, lists, links, image upload, HTML view), drafts, categories and SEO
- Programs, Gallery (bulk drag-and-drop upload), Testimonials, FAQs
- **Page Sections**: edit every small list on the site (hero chips, stats, why-us items, steps, documents, franchise plans and prices, and more)
- **Site Settings**: logo, favicon, every homepage text and image, contact details, social links, default colours and mode, SEO and tracking
- Media library and admin users

## Update — December 2026 (Schools, Applications, Franchise, Photos & Videos, Awards)

**How to update a live site:** upload and extract the zip into `public_html`, replacing the existing files. **Keep your `data` and `uploads` folders.** The first time anyone opens the website, it automatically:
- creates Home Slides, Videos and Awards
- adds the Parents Corner and Franchise model lists
- adds the phone numbers and addresses from the sheet to Bemina (Srinagar) and Green Park Colony (Patiala), but only where those fields are still empty

**Then do this once:** Admin → **Email Settings** → check the addresses and SMTP details → **Save & Send Test Email**.

### New on the website
- **Our Schools:** a state-based school finder. Pick your state (or tap a state chip showing its Admission Open and Opening Shortly counts), search by city, area or pincode, switch between All / Admission Open / Opening Shortly, or press Near me. Each school card shows its address and phone numbers, with Apply Now or Register Interest.
- **Campus Admission** (`/admission`): an Admissions Open banner with classes and live counts, 3 steps, and a finder that shows **only Admission Open schools**. A general enquiry form sits below.
- **School page:** an Apply for Admission form at the top (or Register Interest for Opening Shortly schools), contact card, phone numbers, map, photos and videos.
- **Franchise:** the enquiry form is in the banner, with a Playway / Montessori model choice. Below it: Preschool and Daycare model cards, support, process, FAQs and the school network.
- **Photos & Videos** (`/gallery`) with Photos and Videos tabs, filters by category and school, a lightbox, and a YouTube or MP4 video player. A Photos & Videos section was also added to the home page.
- **Awards section** on the home page and the Photos & Videos page. It shows your awards from Admin → Awards. Until you add awards, it shows your milestones instead (years of trust, schools, programs, age group).
- **Home page slider** (4 slides with your photos), a **scrolling announcement bar** and a **Parents Corner** page (a day at Motherhood, how we stay connected, FAQs).
- **Animations:** sliding banners, words rising in one by one, bouncing class chips, floating bubbles and balloons, swinging award medals with falling confetti, cards popping in, jelly hover effects and a sparkle cursor trail. Switch them on or off and choose the style in Site Settings → Colours & Theme.

### New in the admin panel
| Menu | What you can do |
|---|---|
| Applications | Admission applications, Opening Shortly interest, franchise, contact and career messages. The **Email** column shows Sent or Resend: click it to resend one, or use **Resend not emailed** for all. Filter by type, status, state, school or email status. Export to CSV. |
| Email Settings | Main notification email(s), admin copy, also email the school, thank-you email to parents, sender, choice of **SMTP or PHP mail()**, and **Save & Send Test Email**. |
| Schools | Status badges, phone numbers (separate several with `||`), school email, age group and capacity. |
| Import from Sheet | Paste rows from Excel or Google Sheets (STATUS · CITY · STATE · NUMBER · Address). Schools that already exist are updated; new ones are added. |
| Home Slides | Edit the big banner slides: picture, heading, text and buttons. |
| Photos / Videos / Awards | Upload photos in bulk, link photos and videos to a school, add YouTube links or MP4 videos, and add awards. |
| Header Menu | Drag to reorder, rename, hide or move items into the dropdown; edit the header button, the sticky menu and the announcement bar. |
| Site Settings → Colours & Theme | Palette, custom colours, heading font, corner roundness, animation style and speed, floating decorations, bubbles, hover effects, cursor trail. |

## Centres (December 2026)
| Status | Centre | State |
|---|---|---|
| Admission Open | Bemina, Srinagar | Jammu & Kashmir |
| Admission Open | Green Park Colony, Patiala | Punjab |
| Opening Shortly | Patna | Bihar |
| Opening Shortly | Talab Tillo, Jammu | Jammu & Kashmir |
| Opening Shortly | Wangipora Bala, Sumbal Sonawari | Jammu & Kashmir |
| Opening Shortly | Channapatna | Karnataka |
| Opening Shortly | Bidar | Karnataka |
| Opening Shortly | Bhubaneswar | Odisha |
| Opening Shortly | Rourkela | Odisha |
| Opening Shortly | Muzaffarnagar | Uttar Pradesh |

Bemina, Srinagar: 9 A, Usmanabad - Sector 1, Bemina, Srinagar - 190018 · 9622301892
Green Park Colony, Patiala: 106 - Green Park Colony, Sirhind Road, Near Autoways Workshop, Patiala, Punjab - 147001 · 9855702198 / 9855435135

If the site was already live, uploading this version replaces the old centre list with these 10 **once**. After that, centre changes made in the admin panel are never overwritten.

## Email (PHPMailer + SMTP)
Admin → Site Settings → **Email & SMTP**
- Every enquiry form (admission, centre pre-registration, franchise, contact, careers) is emailed to **info@motherhoodpreschoolanddaycare.com**. You can change this address or add more, separated by commas.
- **Sending method:** choose **SMTP** (recommended) or **PHP mail()**.
- **SMTP for a cPanel mailbox:** host `mail.motherhoodpreschoolanddaycare.com`, port 465 + SSL (or 587 + TLS), username `info@motherhoodpreschoolanddaycare.com` and that mailbox's password.
- **Gmail:** host `smtp.gmail.com`, port 587 + TLS, with an App Password. **Zoho:** host `smtp.zoho.in`.
- Click **Send test** to check it works. If sending fails, the last error is shown on that page, and the enquiry is still saved in Enquiries.
- Optional: send an automatic thank-you email to parents who give an email address.
- Clicking Reply on an enquiry email replies straight to the parent.

## Install with MySQL (recommended)
1. **Upload** everything in this folder into `public_html` (or a sub-folder). Make the **`uploads`** folder writable (755 or 775).
2. **Create the database:** cPanel → *MySQL® Databases*. Create a database (e.g. `cpuser_motherhood`) and a user, then add the user to the database with **ALL PRIVILEGES**.
3. **Import:** cPanel → *phpMyAdmin* → click the database → **Import** → choose **`database/motherhood.sql`** → **Go**.
   This creates 13 tables (`mh_` prefix) with the 10 schools, programs, home slider, blogs, FAQs, page content and settings.
4. **Connect:** open `config.php` and fill in (same as Little Dreamers):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'u123456789_motherhood');
   define('DB_USER', 'u123456789_motherhood');
   define('DB_PASS', 'your-db-password');
   ```
5. Open `https://yourdomain.com/admin/` **straight away** and create your admin login. Then add the Resend API key in **Email Settings**.
6. You can delete `server.php` and the `data` folder. They are only needed without a database.

**Tables:** `mh_admins`, `mh_centers`, `mh_blogs`, `mh_programs`, `mh_testimonials`, `mh_gallery`, `mh_videos`, `mh_awards`, `mh_slides`, `mh_faqs`, `mh_blocks`, `mh_enquiries`, `mh_settings`.
**Backups:** phpMyAdmin → Export (the database), plus download the `uploads` folder (photos and videos).

## Install without a database (optional)
1. Leave `db → name` empty in `config.php`. Upload everything into `public_html` (or a sub-folder).
2. Make sure the **`data`** and **`uploads`** folders are writable (permission 755 or 775 in File Manager).
3. Open your website. On the first visit it creates all content automatically: your 10 centres, programs, FAQs, blog posts and page text.
4. Open `https://yourdomain.com/admin/` **straight away**. The first visit there asks you to create your admin login.
5. You can delete `server.php` (it is only for testing on your own computer).

*Sub-folder install:* in `.htaccess`, change `RewriteBase /` to `RewriteBase /your-folder/`.
*Nginx:* route `/centers/{slug}` to `center.php?slug=`, `/blog/{slug}` to `post.php?slug=`, and `/{page}` to `{page}.php`, and deny `/data`.

**Backups (file mode):** download the `data` and `uploads` folders.

## Run it on your computer
```
php -S localhost:8000 server.php
```
Then open http://localhost:8000.

## Forgot the admin password?
From cPanel Terminal or SSH: `php admin/reset-password.php you@example.com NewPassword123`

## Please review after installing
- **Photos:** your logo and 4 child photos are built in (hero, intro, why-us, holistic, call-to-action and page banners). Centre photos and the gallery still use friendly illustrations, so upload real photos on each centre and in Gallery. Any image can be changed in Settings → *Home — Hero / Sections*.
- **Centre details:** addresses, phone numbers, centre heads and timings were not available, so pages fall back to the main number and hours. Map pins are placed by area name, and the latitude/longitude values are approximate (used for "Near me"). Add exact details in Admin → Centres.
- **FAQ answers** were written from the content on your current website. Check them in Admin → FAQs.
- **Testimonials:** one hidden example only. Add real parent reviews and switch them to Visible.
- The Google Tag Manager ID and Google verification code from your current site are pre-filled in Settings → SEO & Tracking.
- Enquiry email alerts: set an address in Settings → Contact Details. Your hosting must allow PHP `mail()`.

## Folder map
```
index.php, about.php … public pages        admin/          admin panel
center.php  → /centers/{slug}             includes/       core code (blocked from the web)
post.php    → /blog/{slug}                assets/         css, js, images
uploads/    uploaded images               database/       motherhood.sql (import in phpMyAdmin)
                                          data/           only used without a database
```

## Changing images (admin)

Every picture on the website can be changed from the admin panel:

| What | Where in the admin |
|---|---|
| Logo, favicon | Site Settings → **General & Branding** |
| Home slider (child pictures, text, buttons) | **Home Slides** |
| Home slider background photo, all page banners (picture + background photo for each page), Admissions / Franchise banner backgrounds, Why Us photo, About call-to-action picture, default school photos, default blog cover, default video thumbnail, 404 picture, admin login picture | Site Settings → **Banners & Images** |
| Home sections (intro, learning, why choose us, holistic, daycare, call-to-action) | Site Settings → **Home — Sections** |
| About page photo | Site Settings → **About Page** |
| Admissions banner picture | Site Settings → **Admission Page** |
| Social share image | Site Settings → **SEO & Tracking** |
| Each school's photo and gallery | **Schools** → Edit |
| Programs, blog covers, photos, videos, awards, testimonials | their own pages in the admin |

Leave a box empty to keep the built-in picture. **Restore default** puts the original back.

## Sending email with Resend

Admin → **Email Settings** → *How should emails be sent?* → **Resend** (default), **SMTP** or **Server mail**.

**Resend API key (admin panel).** There are three places to add it, all saving the same key in the database (`mh_settings.resend_key`):
- the **Dashboard** box "Add your Resend API key" (shown until a key is saved);
- the sidebar **Resend API Key** page: add, replace, remove, or save and send a test email. A yellow dot shows while no key is saved;
- **Email Settings → Resend**.

**Resend.** The admin only pastes the API key:
1. Resend → **API Keys** → *Create API Key* (permission: *Sending access*). Copy the key and paste it in **Resend API key**, then save. The box shows "API key in use: re_xxx••••xxxx · saved here".
2. Resend → **Domains**: verify `motherhoodpreschoolanddaycare.com` (add the DNS records it shows).
3. Press **Save & Send Test Email**.

Everything else is set in the system (`config.php`):
```php
define('RESEND_API_KEY', '');                                   // optional; a key pasted in the admin wins
define('RESEND_API_URL', 'https://api.resend.com/emails');
define('MAIL_FROM', 'info@motherhoodpreschoolanddaycare.com');
define('MAIL_FROM_NAME', 'Motherhood Preschool & Daycare');
```
Emails go over HTTPS (port 443), so they also work on hosting that blocks SMTP ports.

**Resend sender:** Resend sends from `info@littledreamersatcambridge.com` (`RESEND_FROM` in `config.php`, or `resend_from` in `mh_settings`), a domain already verified in Resend. This address is used **only** for Resend. SMTP and Server mail keep `info@motherhoodpreschoolanddaycare.com`. Replies to application emails still go to the parent.

**Admission enquiry emails (Resend):** set them in Admin → Email Settings → Resend → *Admission enquiry emails*. **From** defaults to `info@littledreamersatcambridge.com`; **To** defaults to `info@motherhoodpreschoolanddaycare.com` and can hold several addresses, comma separated. They apply to the campus admission form and the school apply / interest forms, and the parent's thank-you email uses the same From. Sending uses the official Resend PHP library (bundled in `includes/lib/resend`, needs PHP 8.1+):
```php
$resend = Resend::client('re_xxxxxxxxx');
$resend->emails->send([
  'from' => 'info@littledreamersatcambridge.com',
  'to' => 'info@motherhoodpreschoolanddaycare.com',
  'subject' => 'New Admission Application — …',
  'html' => $applicationEmail,
]);
```
On older PHP versions the same request is sent with cURL automatically.

**Admin OTP (forgot password):** on the login page, click **Forgot password? Get a code by email** and enter the admin email. A 6-digit code is emailed through Resend. It is valid for 10 minutes, allows 5 tries, and a new code can be sent once a minute. Enter the code and a new password.

Failed emails show a red **Resend** chip in Admin → Applications. Click it, or use "Resend N not emailed", after fixing the key.

## Update — 23 Dec 2026
- **Phone number** moved to the right side of the top strip, as a yellow button with a ringing phone icon. It is also shown on phones. Change it in Admin → Site Settings → Contact Details → Phone (and WhatsApp number).
- **Removed:** the "15+ Years of Brand Trust" and "Centres Across India" stats (home, about, franchise, and the awards fallback), the franchise stats band, and the "10 Schools" badge on the home slider. The counter in the top strip was replaced by the phone number.
- **Office timings:** Monday – Saturday, 10:00 AM – 7:00 PM (Admin → Contact Details → Office timings).
- **"Motherhood"** is written with a small h everywhere.
- **Admissions page:** the school finder shows Admission Open and Opening Shortly schools, with tabs.
- **Pictures:** each program has an animated illustration (Programs page, home "What we offer", each school page). The About "Our approach" section has a picture, changeable in Banners & Images → `about_approach_image`. You can replace any program picture in Admin → Programs → Edit.
- **Animation:** school pages have word-by-word titles, a floating photo with a spinning dashed ring, bobbing badges, balloons, a flying plane, a pulsing Apply button, and details and facilities that pop in. Program pictures and the About picture float gently.
