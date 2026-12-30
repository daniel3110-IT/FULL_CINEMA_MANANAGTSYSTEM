# demo_data/assets — Demo Assets & Interactive-Map Test Data

> Dev/Test only.

| Need | Canonical path |
|---|---|
| Media seed store (posters, backdrops, badges, halls) | `dev_and_test/assets/dev_test_media/` |
| Newer media store (cinema_assets + media mirror) | `dev_and_test/test_assets_media/` |
| Interactive-map static SPA | `app/assets/interactive-map/` |
| Seeding tool into runtime dirs | `dev_and_test/tools_dev/seed_media_assets.py` |

`interactive-map/` in this folder is the drop zone for interactive-map TEST
fixtures (room coordinate overrides, parking-zone samples). The runtime data
itself lives in the DB (`seed_interactive_map.php`) and `app/assets/interactive-map/`.
