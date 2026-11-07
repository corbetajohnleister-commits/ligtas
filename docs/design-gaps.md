# Design gaps and assumptions

The reference covers 23 desktop screens at 1440 px. The component gallery is a local development aid and has no reference screen. It is unavailable outside local and test environments. Its [desktop](screenshots/gallery-desktop.png) and [mobile](screenshots/gallery-mobile.png) screenshots record this additional surface.

## Owner review

- Pressure: success below 50%, warning from 50%, danger from 95%.
- Near capacity starts at 80% occupancy.
- Stock status rules follow section 7 of the build brief.
- Barangay Admins may create centers in their own barangay.
- Two-factor authentication is mandatory for admins.
- Invitations expire after 72 hours.
- Below 1024 px, the sidebar becomes a drawer and cards stack vertically; from 1024 to 1279 px the sidebar remains while grids shrink.

Screenshots for unreferenced states will be added when those states are implemented. The component gallery has no reference screenshot to compare against.

The public center finder and legal pages use interim copy while the domain data and owner-approved terms are pending. Their copy is in `lang/en/public.php`. The role home routes currently render explicit empty states until Phase 3–5 screens are built. The consent terms version defaults to `2026-05` in configuration and requires owner approval before launch.

The admin invitation directory and acceptance form use shared app and auth components. The reference does not show the acceptance form. Its screenshot remains part of Phase 1 visual QA. An admin who leaves two-factor setup before confirmation remains invited and needs a coordinator to reissue access; recovery is not yet implemented.

The guest center finder uses the resident center card style in a public shell. Its [desktop screenshot](screenshots/center-finder-public.png) records the layout. Center coordinates and verified road data are not provided in the reference, so map markers and directions remain pending verified geographic data; no approximate emergency directions are shown.
