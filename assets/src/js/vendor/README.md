# Vendored Embla Carousel scripts

Both UMD files come from the npm packages `embla-carousel` and
`embla-carousel-class-names` at version 8.6.0. Keep the [upstream MIT notice](LICENSE-embla.txt)
with both scripts when redistributing the theme. Load the carousel core before the
Class Names plugin, then load the theme's carousel initializer.

To refresh, use the versions pinned in `package-lock.json`, copy the two UMD files
from their package directories under `node_modules`, and verify the corresponding
upstream license. Node is only needed to refresh these vendored files or run BrowserSync.
