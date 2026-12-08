# V3.1 UX preview verification | 8 December 2026

Base client review: 0013811a05079340048547b95162afcf999a587b. This branch does not replace the current client link, V1/V2, or the client domain.

- Scroll-linked opening-to-background crossfade, progressive blur, and early dock. At approximately 22% scroll (about 206 px on a 936 px viewport) desktop showed the second scene, ~9.8 px blur, and the dock. Mobile uses a later dock threshold so the opening stays readable; animations are reduced when requested.
- Centered 480 px shell on wide screens, full-width on phones. Four distinct original illustrative banners. Desktop pointer drag, emulated tablet/mobile touch, keyboard arrows/dots, and last-to-first wrap verified. Autoplay has pause/continue and respects the reduced-motion preference.
- Dedicated static search, local topic suggestions, full result lists, and shareable detail/list hash routes. Verified browser Back preserves search query and returns to the old homepage scroll position. The drawer's destinations map to actual lists/detail, not placeholder dialogs.
- Published program copy retained: I’dad, five pillars, facilities, entry requirements, scholarship assessment, FAQ, and original official-program vision. New artistic images are illustrations, not historical photos of students or campus. No invented testimonials, actual donor counters, or donation features.
- Registration buttons still point to the requested Netlify URL. Verified href and navigation against an intercepted GET, with no data submitted and no code/settings of the third-party form touched.
- Chromium smoke tests passed at 1363×936, 820×1180, and 390×844, plus mobile reduced motion. No local JS errors or failed assets. This was browser-device emulation, not a physical phone test.
