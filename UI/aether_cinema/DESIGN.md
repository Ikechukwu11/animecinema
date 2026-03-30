# Design System Specification: Cinematic Immersion

## 1. Overview & Creative North Star: "The Obsidian Stage"
This design system is built on the philosophy of **The Obsidian Stage**. In a world of infinite content, the UI must act as a silent, premium theater—vanishing into the background to let the vibrant artistry of anime and cinema take center stage. 

We move away from the "boxy" grid of traditional streaming apps. Instead, we utilize **Intentional Asymmetry** and **Tonal Depth** to create a sense of discovery. By overlapping high-definition key art with floating typography and using varying levels of charcoal surfaces, we create a UI that feels sculpted rather than built.

## 2. Color Theory: Depth Without Lines
Our palette is rooted in the "Deep Black" and "Charcoal" spectrum, punctuated by a high-energy Electric Purple (`primary: #cc97ff`).

### The "No-Line" Rule
**Prohibit 1px solid borders for sectioning.** To define a new content area or sidebar, use a background shift. For example, a navigation rail should sit on `surface_container_low` (#131313) against a `background` (#0e0e0e) canvas. Boundaries are felt through value changes, not drawn with lines.

### Surface Hierarchy & Nesting
Treat the UI as physical layers of smoked glass. 
*   **Base Level:** `background` (#0e0e0e) - The infinite void.
*   **Sectional Level:** `surface_container` (#1a1a1a) - Defining large content blocks.
*   **Interactive Level:** `surface_container_highest` (#262626) - For cards and elevated panels.
*   **The Glass Rule:** For floating overlays (modals, player controls), use `surface_bright` (#2c2c2c) at 60% opacity with a `20px` backdrop-blur.

### Signature Textures
Main CTAs must never be flat. Apply a linear gradient from `primary` (#cc97ff) to `primary_dim` (#9c48ea) at a 135-degree angle. This adds a "neon-glow" energy consistent with high-octane anime aesthetics.

## 3. Typography: Editorial Authority
We pair the structural elegance of **Plus Jakarta Sans** for displays with the hyper-readability of **Inter** for UI metadata.

*   **Display (Plus Jakarta Sans):** Use `display-lg` (3.5rem) for hero movie titles. Tighten letter spacing (-0.02em) to give it a "poster" feel.
*   **Headlines (Plus Jakarta Sans):** `headline-md` (1.75rem) should be used for category rows. Use "Sentence case" to maintain a premium, modern tone.
*   **Body (Inter):** `body-md` (0.875rem) is the workhorse for synopses. Use `on_surface_variant` (#adaaaa) to reduce visual noise and improve the "cinematic" contrast.
*   **Labels:** Use `label-md` (0.75rem) in All Caps with 0.05em tracking for genre tags or "New Episode" badges.

## 4. Elevation & Depth: Tonal Layering
Traditional drop shadows are too "software-like." We use **Tonal Layering** to convey hierarchy.

*   **The Layering Principle:** To lift a card, move it from `surface_container_low` to `surface_container_highest`.
*   **Ambient Glow:** When a "floating" effect is mandatory (e.g., a hover state on a movie poster), use a shadow tinted with the `primary` color (#cc97ff) at 5% opacity, with a `40px` blur. It should look like the screen is glowing, not casting a shadow.
*   **The "Ghost Border" Fallback:** If accessibility requires a stroke (e.g., a focused input), use `outline_variant` (#484847) at 20% opacity. 

## 5. Components: Sculpted Elements

### Buttons
*   **Primary:** Gradient fill (`primary` to `primary_dim`), `xl` (1.5rem) rounded corners. Text is `on_primary_fixed` (Black) for maximum punch.
*   **Secondary:** `surface_container_highest` fill, no border.
*   **Tertiary:** Transparent background, `primary` text, subtle underline on hover only.

### Cards & Content Discovery
*   **Forbid Dividers:** Use `spacing.8` (2.75rem) of vertical white space to separate rows.
*   **The "Aspect Ratio" Rule:** Anime posters use 2:3; movie backdrops use 16:9. Use `lg` (1rem) corner radius for all media containers.
*   **Hover State:** On hover, a card should scale by 1.05x and shift from `surface_container` to `surface_bright`.

### Inputs & Search
*   **Search Bar:** Use `surface_container_highest` with a `full` (pill) roundedness. Use `on_surface_variant` for placeholder text. No borders—just a subtle inner glow on focus.

### Chips (Genre Tags)
*   **Action Chips:** Small, `md` (0.75rem) roundedness, using `secondary_container` (#6a2785) with `secondary` (#e197fc) text. This provides a distinct "vibe" separate from the main brand purple.

## 6. Do’s and Don’ts

### Do:
*   **Do** use asymmetrical layouts. A hero image can bleed off the right edge of the screen while text is anchored to the left.
*   **Do** use high-quality gradients to mask the bottom of hero images (transitioning from transparent to `background` #0e0e0e) to ensure typography remains legible.
*   **Do** lean into the "Big Imagery" approach. If a choice exists between more text or a larger image, choose the image.

### Don't:
*   **Don't** use pure white (#FFFFFF) for long-form text. Use `on_surface_variant` (#adaaaa) to prevent eye strain in dark environments.
*   **Don't** use 1px dividers to separate list items. Use a `1px` height `surface_container_highest` block that only spans 80% of the width, or better yet, just use spacing.
*   **Don't** use "Default" easing for animations. Use a "Cubic Bezier (0.33, 1, 0.68, 1)" for a snappy, cinematic feel that mimics a camera shutter or slide.