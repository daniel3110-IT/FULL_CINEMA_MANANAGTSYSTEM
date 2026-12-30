# demo_data/media — Mirror of `app/media/`

> Dev/Test only. One-way mirror written by `dev_and_test/sync_demo_media.py`.

```
media/
├── images/   ← mirror of app/media/images/   (posters, logos, badges, ...)
├── videos/   ← mirror of app/media/videos/   (trailers, commercials, previews)
└── audio/    ← mirror of app/media/audio/    (effects, music, announcements)
```

Run while developing:

```bash
python3 dev_and_test/sync_demo_media.py --once      # single sync pass
python3 dev_and_test/sync_demo_media.py --watch     # continuous (2 s poll)
python3 dev_and_test/sync_demo_media.py --status    # counters per folder
python3 dev_and_test/sync_demo_media.py --dry-run   # report only
python3 dev_and_test/sync_demo_media.py --clean     # drop stale mirror files
```

Rules: the tool only READS `app/media/`; operator originals (`*_original.*`)
are mirrored but never deleted by `--clean`; `.gitkeep` files are skipped.
Every run appends one summary line to `../sync_log.txt`.
