# Galeri Sekolah — Landing Page Design Specification

> **Status:** Draft design brief — menunggu proses redesign live di FigCraft dan review visual.
>
> **Tujuan dokumen:** Menjadi acuan tunggal untuk desain dan implementasi ulang landing page Galeri Sekolah. Setelah desain FigCraft selesai, bagian yang masih berupa arahan harus diperbarui menjadi spesifikasi final berdasarkan desain yang benar-benar dibuat. Jangan menyatakan elemen sebagai final sebelum diverifikasi pada dokumen FigCraft.

## 1. Product Context

| Item | Specification |
|---|---|
| Product | Galeri Sekolah |
| Institution | SMKN 1 Krangkeng |
| Product type | Public-facing school documentation and gallery website |
| Main audience | Students, parents, teachers, alumni, and public visitors |
| Primary purpose | Discover school activities, browse published documentation, and understand the school's story |
| Source repository | https://github.com/sulhanqidri/Galeri-Sekolah |
| Design workspace target | FigCraft document connected to this redesign task |
| Scope branch | `feature/landing-page-extracted-20261228` |

Landing page harus terasa seperti identitas digital institusi pendidikan yang memiliki karakter, bukan template SaaS atau website generator generik. Dokumentasi foto dan video sekolah adalah konten utama dan harus mendapat prioritas visual.

## 2. Design Vision

**Art direction:** Premium Editorial Photography + Modern Institutional Identity.

Pengalaman yang dituju:
- Hangat, terpercaya, berkarakter, dan profesional.
- Photography-first: foto dokumentasi menjadi fokus, bukan ornamen antarmuka.
- Editorial: komposisi gambar, judul, caption, dan whitespace terasa terkurasi.
- Kontemporer tanpa kehilangan identitas sekolah.
- Sederhana digunakan oleh pengunjung dari berbagai usia dan perangkat.

Hindari tampilan generik yang mengandalkan gradient, glassmorphism, rounded cards berlebihan, ikon dekoratif, atau animasi tanpa tujuan. Setiap elemen visual harus membantu pemahaman konten, navigasi, atau identitas.

## 3. Brand Identity

### 3.1 Brand colors

Warna berikut adalah fondasi identitas. Desainer boleh membuat tonal scale dan warna pendukung yang memenuhi kontras, tetapi jangan mengganti karakter hijau dan emas.

| Token | Value | Intended role |
|---|---|---|
| Brand Green | `#1F5C3D` | Primary brand, links, selected states |
| Deep Green | `#0D2B1D` | Dark surfaces, footer, strong contrast |
| Mid Green | `#2E7D52` | Secondary brand surfaces and accents |
| Soft Green | `#E7F4ED` | Subtle backgrounds and highlights |
| Brand Gold | `#F4C84A` | Accent, emphasis, selected indicators |
| Cream | `#FBF8F0` | Warm primary surface |

Do not use every color at equal intensity. Establish clear roles and contrast pairs. Gold is an accent, not a body-text color on light backgrounds unless contrast is verified.

### 3.2 Brand assets

Use the existing school crest and favicon where suitable:
- `public/images/crest-smkn1-krangkeng.webp`
- `public/favicon.svg`

Do not redraw, distort, recolor, or replace the official crest. Maintain its aspect ratio and provide meaningful alternative text when it conveys information.

## 4. Design Principles

1. **Content first:** published school documentation is the main attraction.
2. **Distinctive composition:** use editorial rhythm and intentional asymmetry where it improves storytelling.
3. **Clear hierarchy:** visitors should quickly understand what the site is and where to explore.
4. **Consistent system:** color, type, spacing, borders, image treatment, and interaction states must work as one system.
5. **Functional motion:** animation should clarify transitions or provide feedback, never distract.
6. **Responsive by design:** mobile is a considered composition, not a compressed desktop page.
7. **Accessible by default:** semantic structure, readable contrast, keyboard access, and reduced-motion support.
8. **Truthful content:** do not invent metrics, testimonials, events, achievements, dates, or school claims.

## 5. Page Information Architecture

The landing page contains these primary sections. Final order and composition may be refined in FigCraft, but preserve the information and functional intent.

### 5.1 Public navigation

Required content and behavior:
- School identity / crest and Galeri Sekolah name.
- Beranda.
- Galeri, only when the public gallery feature is enabled.
- In-page links to Kegiatan and Tentang when the visitor is on the landing page.
- A role-appropriate account action: Dashboard when authenticated; Masuk when unauthenticated and the login route exists.
- Responsive navigation appropriate to touch and keyboard users.

Navigation must preserve real route destinations and not introduce dead links.

### 5.2 Hero

The hero must communicate the purpose of Galeri Sekolah immediately.

Content:
- A strong editorial headline based on the existing message: “Setiap Momen, Punya Cerita.”
- Short supporting copy about school activities, achievements, and memories.
- A clear CTA to explore activities/gallery.
- Featured album content when available.
- A graceful empty state when there are no featured albums.

Visual direction:
- Use school documentation photography as the dominant visual.
- Maintain sufficient contrast behind text.
- Crop images intentionally with focal-point awareness.
- Do not add fabricated badges, metrics, or promotional claims.

### 5.3 Featured albums

Present up to the available featured albums from backend data. Each item may use:
- Album title.
- Event title.
- First published image.
- Available date metadata.

The layout may be a carousel or an editorial featured composition. If carousel behavior remains:
- Provide visible previous/next controls and position indicators.
- Support touch and keyboard interaction.
- Pause autoplay on hover/focus and avoid autoplay when reduced motion is requested.
- Provide a stable fallback/empty state.
- Never imply that a nonexistent album or image exists.

### 5.4 Latest activities

Show the latest public events from backend data. Each event may show:
- Event title.
- Description, when present.
- Start date, when present.
- Album count.
- Published documentation count.
- Cover image, when available.
- A link to the actual public event page.

Use a distinctive editorial grid or considered image-led layout rather than defaulting to repetitive generic cards. Preserve scanability and predictable links.

### 5.5 About

Explain the role of Galeri Sekolah as the school's digital documentation space. Keep copy factual, concise, and consistent with the existing institutional description. Avoid fabricated awards, statistics, and claims.

### 5.6 Footer

Include:
- Galeri Sekolah and SMKN 1 Krangkeng identity.
- A concise description of the site.
- Only useful navigation or links that exist.
- Current copyright year.

## 6. Design Tokens

The following tokens are the initial foundation. FigCraft must document the final selected values and their actual use after design review.

### 6.1 Color tokens

Create semantic tokens, not only raw palette names. At minimum define:
- `color.brand.primary`
- `color.brand.deep`
- `color.brand.secondary`
- `color.brand.accent`
- `color.surface.page`
- `color.surface.raised`
- `color.text.primary`
- `color.text.secondary`
- `color.text.inverse`
- `color.border.subtle`
- `color.state.focus`

Record HEX values and intended usage. Verify WCAG contrast for text and interactive controls.

### 6.2 Typography

Choose a coherent type system with a clear display/body distinction. Document:
- Font family and fallback stack.
- Font weights actually used.
- Display, H1, H2, H3, body, small, caption, and label sizes.
- Line heights and letter spacing.
- Responsive adjustments.

Do not use too many unrelated font families or decorative typefaces at the expense of readability. Verify that selected fonts load reliably and define system fallbacks.

### 6.3 Spacing and layout

Define a consistent spacing scale and document:
- Main content max-width.
- Page gutters for mobile, tablet, and desktop.
- Section vertical spacing.
- Grid gaps and column behavior.
- Image aspect ratios.
- Alignment and baseline rules.

### 6.4 Shape, border, and elevation

Specify where corner radius, border, shadow, and surface elevation are appropriate. Avoid applying the same radius and shadow to every element. Prefer restrained elevation and clear surface hierarchy.

## 7. Component Specifications

For each reusable component, record:
- Purpose and content structure.
- Dimensions and responsive behavior.
- Typography and color tokens.
- Image ratio and cropping behavior, when relevant.
- Default, hover, focus-visible, active, disabled, and loading states as applicable.
- Keyboard and touch behavior.
- Empty and error states.

Components to specify:
1. Public navigation.
2. Hero content and CTA.
3. Featured album slide and carousel controls.
4. Activity item / event editorial tile.
5. Section heading.
6. About section.
7. Footer.
8. Any additional component introduced by the approved design.

Do not introduce components that have no user or content purpose.

## 8. Responsive Specifications

Design and verify at these reference viewports:
- Mobile: 390 px wide.
- Tablet: 768 px wide.
- Desktop: 1440 px wide.

Document the actual breakpoint rules chosen in the final design. The values above are review viewports, not a mandate to add arbitrary breakpoints.

Verify:
- No horizontal overflow.
- No clipped navigation or inaccessible controls.
- Comfortable reading width and line length.
- Intentional image crop and focal point.
- Touch target sizing.
- CTA visibility and reachability.
- Useful content order on narrow screens.
- No desktop-only interaction required to access content.

## 9. Interaction and Motion

Specify behavior for:
- Navigation and anchor scrolling.
- Carousel controls and indicators.
- Hover and focus feedback.
- Any scroll-triggered transitions.
- Responsive navigation open/close behavior.

Requirements:
- Prefer short, purposeful transitions.
- Respect `prefers-reduced-motion`.
- Do not rely on hover as the only way to reveal information.
- Ensure interactive controls are keyboard accessible.
- Prevent autoplay from interfering with reading or user control.
- Keep motion from causing layout shifts or hiding important content.

## 10. Accessibility Requirements

- Use semantic landmarks and a logical heading hierarchy.
- Provide descriptive alt text for meaningful images; use empty alt for decorative imagery.
- Maintain sufficient text and control contrast.
- Provide visible `:focus-visible` states.
- Ensure keyboard operation for navigation and carousel controls.
- Give buttons and links clear accessible names.
- Do not communicate status using color alone.
- Support reduced motion.
- Ensure content remains usable at narrow viewport sizes and zoomed text.

## 11. Laravel Implementation Mapping

This redesign is a presentation-layer task. Preserve the existing application contracts.

### 11.1 Existing source files in this extraction

| File | Responsibility |
|---|---|
| `resources/views/landing.blade.php` | Landing page markup and server-rendered content |
| `resources/views/components/public-navbar.blade.php` | Shared public navigation component |
| `resources/css/app.css` | Vite/Tailwind CSS entry and shared styles |
| `resources/js/app.js` | Shared public-page interactions |
| `public/favicon.svg` | Site favicon |
| `public/images/crest-smkn1-krangkeng.webp` | School crest |

### 11.2 Existing data contract

The landing view receives:
- `featuredAlbums`: a collection of albums eligible for public featuring.
- `recentEvents`: a collection of public events eligible for display.

Use actual model data and null-safe rendering. Do not fabricate placeholder data in production. Empty states must work when either collection is empty.

Fields currently used by the view include:
- Featured album: `title`, `event.title`, `created_at`, `media.first.caption`, `media.first.title`.
- Recent event: `title`, `description`, `starts_at`, `status`, `albums.count()`, and each album's `public_media_count` / available media.

### 11.3 Existing named routes and conditions

Keep real route names and conditional behavior:
- `home`
- `public.gallery.index` when `config('events.enabled')` is true
- `public.gallery.event`
- `public.gallery.media.file`
- `dashboard` for authenticated users
- `login` only when `Route::has('login')`

The landing page is served through the existing public gallery controller flow. Do not replace backend route/controller logic as part of a visual redesign.

### 11.4 Integration constraints

- Preserve Laravel Blade; do not convert the production page into a static HTML mockup.
- Preserve the Laravel Vite and Tailwind pipeline.
- The CSS and JavaScript entry files are shared with other application pages. Do not overwrite them wholesale or remove unrelated rules/behaviors.
- Scope landing-specific styles and scripts where practical.
- Keep the shared public navbar compatible with other public pages.
- Preserve authentication-dependent navigation.
- Preserve public visibility/moderation rules; never expose unpublished media.
- Do not change database schema, models, controllers, middleware, authentication, permissions, storage, or server configuration.
- Do not change production files until the FigCraft design and this specification have been reviewed and implementation is explicitly requested.

## 12. Non-Goals and Guardrails

Out of scope:
- Backend or database redesign.
- New authentication or authorization behavior.
- New gallery, album, upload, moderation, or live-streaming features.
- Reworking dashboard or admin screens.
- Changing school identity or official logo.
- Inventing school statistics, testimonials, achievements, or content.
- Changing the default production branch.
- Deploying the redesign.

Do not commit to `main`, merge branches, or modify unrelated files.

## 13. Design Decisions Log

Record meaningful decisions using this format:

| Date | Decision | Reason | Impact |
|---|---|---|---|
| Pending FigCraft review | Final visual direction and section composition | To be decided from the approved FigCraft design | Update before implementation |

Replace the pending row with actual decisions once the design is reviewed.

## 14. Acceptance Criteria

The design is ready for implementation only when all applicable criteria are met:

- [ ] Complete landing page design exists in FigCraft.
- [ ] Navigation, hero, featured albums, latest activities, about, and footer are designed.
- [ ] Mobile (390 px), tablet (768 px), and desktop (1440 px) have been reviewed.
- [ ] Design follows the school's green/gold identity.
- [ ] Photography has clear visual priority and intentional cropping.
- [ ] Typography, spacing, colors, and component states are documented.
- [ ] Carousel and navigation interactions are specified.
- [ ] Empty states and optional data are considered.
- [ ] Accessibility and reduced-motion requirements are addressed.
- [ ] No invented content or statistics are present.
- [ ] Existing Laravel routes, data contracts, and shared assets remain compatible.
- [ ] Final decisions and exact token values match the FigCraft design.
- [ ] No backend or unrelated application files are changed.

## 15. FigCraft Design Reference

After completing the live redesign, update this section with:
- Exact FigCraft document/file name.
- Page or frame names.
- Link to the FigCraft document, if available.
- Final viewport/frame dimensions.
- Components and variants created.
- Review notes and remaining gaps.

Do not fabricate document names, URLs, or completion status. If a detail is unavailable, state that clearly.
