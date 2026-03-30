# Design System Specification: The Cinematic Aperture

## 1. Overview & Creative North Star
This design system is built upon a Creative North Star we call **"The Cinematic Aperture."** 

In professional cinematography, the aperture controls light, depth of field, and focus. This system translates those physical properties into a digital interface. We move away from the "flat web" by using depth-of-field effects (blur), intentional light leaks (vibrant purple accents), and a sophisticated layering of surfaces that mimic the experience of a high-end theater. 

To achieve an editorial, premium feel, we reject the rigid "box-on-box" layout. Instead, we embrace intentional asymmetry and overlapping elements that create a sense of motion and narrative. We do not just display data; we frame stories.

---

## 2. Color & Atmospheric Theory
The palette is anchored by "Obsidian Stage" (`#060e20`), a deep, ink-blue-black that provides infinite depth, contrasted by a vibrant, electric primary purple (`#cc97ff`).

### The "No-Line" Rule
**Explicit Instruction:** Designers are prohibited from using 1px solid borders to define sections. Layout boundaries must be established through color shifts or negative space. 
- Use `surface-container-low` for large background sections.
- Use `surface-container-high` or `surface-container-highest` to pull elements forward.
- Boundaries are felt, not seen.

### Surface Hierarchy & Nesting
Think of the UI as physical layers of smoked glass. 
- **Base Layer:** `surface` (#060e20).
- **Secondary Narrative:** `surface-container` (#0f1930).
- **Focus Elements:** `surface-bright` (#1f2b49).
By nesting a `surface-container-highest` card within a `surface-container-low` section, you create a natural, sophisticated lift that looks expensive and intentional.

### The Glass & Gradient Rule
To prevent a "flat" appearance, floating elements (modals, dropdowns, navigation bars) should utilize **Glassmorphism**. Apply a semi-transparent `surface_variant` with a 20px-40px backdrop blur. 
- **Signature Texture:** Use a subtle linear gradient for primary actions, transitioning from `primary` (#cc97ff) to `primary_dim` (#9c48ea). This adds a "lithographic" quality to buttons that flat colors lack.

---

## 3. Typography: Editorial Authority
We utilize **Plus Jakarta Sans** for its geometric clarity and cinematic proportions.

- **Display (lg/md/sm):** Reserved for film titles and hero statements. Use `tight` letter spacing (-0.02em) to create an authoritative, "big screen" impact.
- **Headlines:** Used for section headers. Ensure ample `spacing-12` (3rem) above headlines to give the content "breathing room."
- **Title (lg/md/sm):** Used for navigation and card titles. These should feel architectural and sturdy.
- **Body & Labels:** Prioritize legibility. Use `body-md` (#dee5ff) for long-form descriptions to ensure high contrast against the Obsidian background.

---

## 4. Elevation & Depth
In this design system, shadows are light, and light is depth.

### The Layering Principle
Avoid "Drop Shadows" in the traditional sense. Depth is achieved by "stacking" the surface tiers.
- **Step 1:** `surface` (The Floor)
- **Step 2:** `surface-container-low` (The Platform)
- **Step 3:** `surface-container-highest` (The Subject)

### Ambient Shadows
When an element must float (e.g., a movie poster detail), use an **Ambient Shadow**:
- **X/Y:** 0, 10px.
- **Blur:** 30px.
- **Color:** A 10% opacity version of `surface_container_lowest` (#000000). 
This mimics natural light dispersion rather than a harsh artificial edge.

### The "Ghost Border" Fallback
If a container requires a boundary for accessibility, use a **Ghost Border**: 1px width using `outline_variant` (#40485d) at **15% opacity**. It should be barely perceptible.

---

## 5. Signature Components

### Primary Buttons
- **Shape:** `rounded-DEFAULT` (8px).
- **Color:** Gradient from `primary` to `primary_container`.
- **Text:** `label-md` in `on_primary_fixed` (Black).
- **Interaction:** On hover, increase the `surface_tint` glow effect.

### Content Cards (The Feature Frame)
- **Rule:** No dividers. 
- **Structure:** Use `surface-container-high` for the card body. 
- **Typography:** Overlap the title (`title-lg`) slightly over the image/media area to break the "boxed" layout.

### Chips (Genre & Tags)
- **Style:** Use a `surface-variant` background with `on_surface_variant` text.
- **Shape:** `rounded-full`.
- **Constraint:** Use only for categorization, never for primary navigation.

### Input Fields
- **Background:** `surface_container_lowest`.
- **Border:** Ghost Border (15% `outline_variant`).
- **State:** On focus, the border transitions to a 1px solid `primary` with a 4px soft outer glow of the same color.

### Cinema-Specific Component: The "Spotlight" Carousel
A bespoke component for this system. Use `display-md` typography. The active item should have a subtle `primary` glow emanating from behind it (using a blurred circle of `primary_dim`), creating a "backlit" effect like a projector screen.

---

## 6. Do’s and Don’ts

### Do:
- **Use Asymmetry:** Place a `headline-lg` off-center to create a modern, editorial rhythm.
- **Embrace Space:** Use `spacing-16` (4rem) or `spacing-24` (6rem) between major sections to let the "Obsidian Stage" breathe.
- **Leverage Contrast:** Use the vibrant `tertiary` (#ff95a0) for "Live" indicators or urgent alerts—it cuts through the purple/blue theme perfectly.

### Don’t:
- **Never use 100% white text:** Use `on_surface` (#dee5ff). Pure white (#FFFFFF) causes "halogen glow" eye strain on deep dark backgrounds.
- **Never use dividers:** If you feel the need for a line, use an extra `spacing-8` (2rem) of vertical white space instead.
- **Avoid standard 4px corners:** Always stick to the `DEFAULT` (8px) for a softer, more modern "appliance" feel.