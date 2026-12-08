# V3 design QA

Reference: https://rumah-yatim.org/, inspected on December 8, 2026.
Viewports: desktop 1363×936, tablet 820×1180, mobile 390×844.
Scope: separate non-transactional proof of layout. All charts/content/photographs are examples, not live Rumah Yatim material. No real organization identifiers or payment destinations are displayed.

## Browser evidence and measured structure
- Full-height hero and fixed 50 px top bar. On-scroll navigation, full-bleed backdrop and centered white content column, up to 480 px, with 16 px horizontal insets.
- Plus Jakarta Sans (licensed OFL distribution), base 16 px; reference menu title 18 px/600, card titles 14 px/700, input 14 px, card action 14 px/600.
- Text colors #020817 and #414042, panels #FFF and #F1F5F9, floating help #009CE0. Column shadow 0 10px 15px -3px and 0 4px 6px -4px (10% black).
- Search 448×46 px at full column width, radius 12 px and padding 12px 16px 12px 40px. Slider 448×280 px with radius 16 px. Mobile width of each is column minus 32 px.
- Four slide indicators, two rows of four category controls, article strips, five-card program strip, news, inspiration, feature banner and follow-up cards, video tiles, comments, guidance CTA, footer, and fixed five-item navigation with raised center control.
- Captured the scrollable homepage in overlapping viewport slices rather than a top-level fullPage screenshot; the reference uses an internal scroll container. Remote content and banner slides vary.

## Corrections after side-by-side comparison
- Adjusted mobile hero crop and tablet title scale, softened the outer stage backdrop, and adjusted vertical category spacing.
- Used original generated photographs and fictional example content in place of reference photos and campaign artwork. Functional icons use Lucide, not the official logo or illustrations. No remote asset hotlinks. Font and icon licenses are included.
- Working navigation drawer, scroll-to-content affordance, local search, swipe and keyboard carousel, navigation dock, and safe demo information dialogs. Browser checks passed at all three widths for these interactions, overflow, asset loading, JS errors, and no requests to external services.
- Videos, consultations, payment, login, registration and app download are non-transactional demo equivalents, not copied live services. Exact pixels necessarily differ within illustrative media, icon artwork and text. The reference's dynamic data and integrations remain out of scope.

final result: passed for the scoped demo layout and interactions (not pixel-identical).
