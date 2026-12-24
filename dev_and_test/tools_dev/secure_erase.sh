#!/usr/bin/env bash
# ============================================================================
# secure_erase.sh — Rev. 83: secure erasure of sensitive Dev/Test leftovers.
#
# Removes untracked, secret-bearing Dev/Test artifacts (e.g. credential
# backups such as dev_and_test/backupdata_notauch/) and keeps an audit log.
#
# Usage (from anywhere):
#   bash dev_and_test/tools_dev/secure_erase.sh [MODE] [OPTIONS] <TARGET> [...]
#
# Modes (default: --fast):
#   --fast       Unlink (rm) + sync; recommended on SSD/NVMe and CoW
#                filesystems where overwriting cannot be guaranteed anyway.
#   --shred      Overwrite each file before unlinking (shred -n <passes> -z -u).
#                Effectively only on classic rotational disks (HDD).
#   --nuclear    --shred with 7 passes (maximum).
#   --dry-run    Show what would happen; change nothing.
#
# Options:
#   --passes N        Overwrite passes for --shred (default 3, allowed 1..35)
#   --yes             Skip the interactive confirmation ('ERASEN')
#   --log FILE        Log file (default: dev_and_test/tools_dev/logs/secure_erase_<stamp>.log)
#   --allow-outside   Allow targets outside dev_and_test/ (dangerous)
#   --allow-tracked   Do not refuse git-tracked files (they stay in git history!)
#   --allow-root      Allow execution as root
#   --help
#
# Safety gates:
#   - targets must live inside dev_and_test/ (else --allow-outside)
#   - / /home /tmp /usr ... $HOME and the repo root are always refused
#   - git-tracked files are refused (erasing does not rewrite git history)
#   - symlinks are never followed (only the link itself is removed)
#   - no root execution (unless --allow-root)
#   - without --yes an interactive 'ERASEN' confirmation is required
# ============================================================================
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DEV_DIR="$REPO_ROOT/dev_and_test"

MODE="fast"
DRY_RUN="no"
ASSUME_YES="no"
PASSES="3"
ALLOW_OUTSIDE="no"
ALLOW_TRACKED="no"
ALLOW_ROOT="no"
STAMP="$(date +%Y%m%d_%H%M%S)"
LOG_FILE="$DEV_DIR/tools_dev/logs/secure_erase_${STAMP}.log"
TARGETS=()
RESOLVED=()
MOUNTS=()

ERASED_FILES=0
ERASED_OTHER=0
ERASED_DIRS=0
FAILED=0

usage() {
    sed -n '2,35p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
}

need_value() {
    if [ $# -lt 2 ]; then
        echo "[secure_erase] FEHLER: Option $1 braucht einen Wert." >&2
        exit 2
    fi
}

log()  { printf '%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG_FILE"; }
warn() { printf '%s WARN: %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG_FILE" >&2; }
die()  { printf '%s FEHLER: %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG_FILE" >&2; exit 1; }

# ---------------------------------------------------------------------------
# Argumente
# ---------------------------------------------------------------------------
while [ $# -gt 0 ]; do
    case "$1" in
        --fast)          MODE="fast" ;;
        --shred)         MODE="shred" ;;
        --nuclear)       MODE="shred"; PASSES="7" ;;
        --dry-run)       DRY_RUN="yes" ;;
        --yes)           ASSUME_YES="yes" ;;
        --allow-outside) ALLOW_OUTSIDE="yes" ;;
        --allow-tracked) ALLOW_TRACKED="yes" ;;
        --allow-root)    ALLOW_ROOT="yes" ;;
        --passes)        need_value "$@"; PASSES="$2"; shift ;;
        --passes=*)      PASSES="${1#--passes=}" ;;
        --log)           need_value "$@"; LOG_FILE="$2"; shift ;;
        --log=*)         LOG_FILE="${1#--log=}" ;;
        --help|-h)       usage; exit 0 ;;
        --)              shift
                         while [ $# -gt 0 ]; do TARGETS+=("$1"); shift; done
                         continue ;;
        -*)              echo "[secure_erase] FEHLER: Unbekannte Option: $1" >&2; exit 2 ;;
        *)               TARGETS+=("$1") ;;
    esac
    shift
done

case "$PASSES" in
    ''|*[!0-9]*)
        echo "[secure_erase] FEHLER: --passes erwartet eine Zahl 1..35 (ist: '$PASSES')." >&2
        exit 2 ;;
esac
if [ "$PASSES" -lt 1 ] || [ "$PASSES" -gt 35 ]; then
    echo "[secure_erase] FEHLER: --passes außerhalb 1..35: $PASSES" >&2
    exit 2
fi

if [ "${#TARGETS[@]}" -eq 0 ]; then
    usage >&2
    echo "[secure_erase] FEHLER: Kein Ziel angegeben." >&2
    exit 2
fi

if [ "$(id -u)" -eq 0 ] && [ "$ALLOW_ROOT" != "yes" ]; then
    echo "[secure_erase] FEHLER: Nicht als root ausführen (--allow-root nur für Notfälle)." >&2
    exit 1
fi

mkdir -p "$(dirname "$LOG_FILE")" 2>/dev/null || {
    echo "[secure_erase] FEHLER: Log-Verzeichnis nicht anlegbar: $LOG_FILE" >&2
    exit 1
}
: > "$LOG_FILE"

# ---------------------------------------------------------------------------
# Sicherheitsgates
# ---------------------------------------------------------------------------
PROTECTED=(
    "/" "/bin" "/boot" "/dev" "/etc" "/home" "/lib" "/lib64" "/media" "/mnt"
    "/opt" "/proc" "/root" "/run" "/sbin" "/srv" "/sys" "/tmp" "/usr" "/var"
    "$HOME" "$REPO_ROOT" "$DEV_DIR"
)

validate_target() {
    local raw="$1" abs p rel

    if [ ! -e "$raw" ] && [ ! -L "$raw" ]; then
        die "Ziel existiert nicht: $raw"
    fi
    if [ -L "$raw" ]; then
        die "Ziel ist ein Symlink (wird nicht verfolgt): $raw"
    fi

    abs="$(realpath -m -- "$raw")"

    for p in "${PROTECTED[@]}"; do
        if [ "$abs" = "$p" ]; then
            die "Geschütztes Ziel abgelehnt: $abs"
        fi
    done

    case "$abs" in
        "$DEV_DIR"/*) : ;;
        *)
            if [ "$ALLOW_OUTSIDE" != "yes" ]; then
                die "Ziel außerhalb von dev_and_test/ abgelehnt (--allow-outside nötig): $abs"
            fi
            ;;
    esac

    if git -C "$REPO_ROOT" rev-parse --is-inside-work-tree >/dev/null 2>&1; then
        case "$abs" in
            "$REPO_ROOT"/*)
                rel="${abs#"$REPO_ROOT"/}"
                if [ -n "$(git -C "$REPO_ROOT" ls-files -- "$rel" 2>/dev/null | head -n 1)" ]; then
                    if [ "$ALLOW_TRACKED" != "yes" ]; then
                        die "git-getrackt — Löschen ändert die Git-History nicht (erst 'git rm' + History bereinigen): $abs"
                    fi
                    warn "git-getrackt (--allow-tracked): Daten bleiben in der Git-History! $abs"
                fi
                ;;
        esac
    fi
}

# ---------------------------------------------------------------------------
# Hilfsfunktionen
# ---------------------------------------------------------------------------
describe_target() {
    local t="$1" nf nd nl
    if [ -d "$t" ] && [ ! -L "$t" ]; then
        nf="$(find "$t" -type f 2>/dev/null | wc -l | tr -d ' ')"
        nl="$(find "$t" ! -type d ! -type f 2>/dev/null | wc -l | tr -d ' ')"
        nd="$(find "$t" -mindepth 1 -type d 2>/dev/null | wc -l | tr -d ' ')"
        printf 'Verzeichnis · %s Datei(en), %s Link(s)/Spezialdatei(en), %s Unterverzeichnis(se)' \
            "$nf" "$nl" "$nd"
    else
        printf 'Datei · %s Bytes' "$(stat -c %s -- "$t" 2>/dev/null || echo '?')"
    fi
}

advise_target() {
    local t="$1" fstype src rota

    fstype="$(stat -f -c '%T' -- "$t" 2>/dev/null || echo unknown)"
    src="$(findmnt -n -o SOURCE --target "$t" 2>/dev/null | head -n 1 || true)"
    src="${src%%\[*}"   # "/dev/nvme0n1p2[/home]" -> "/dev/nvme0n1p2"
    rota=""
    if [ -n "$src" ] && command -v lsblk >/dev/null 2>&1; then
        rota="$(lsblk -ndo ROTA -- "$src" 2>/dev/null | head -n 1 || true)"
    fi

    log "Dateisystem: $fstype · Quelle: ${src:-?} · rotational: ${rota:-?}"

    if [ "$MODE" = "shred" ]; then
        case "$fstype" in
            btrfs|zfs|tmpfs|overlay|nfs*|cifs|smb*|fuse*)
                warn "shred ist auf '$fstype' nicht garantiert wirksam (CoW/Overlay) — --fast ist praktisch gleichwertig." ;;
        esac
        if [ "$rota" = "0" ]; then
            warn "SSD/NVMe erkannt (rotational=0): Überschreiben ist vom Controller nicht garantiert (Wear-Leveling)."
        elif [ "$rota" = "1" ]; then
            log "HDD erkannt (rotational=1) — shred ist hier wirksam."
        fi
    fi
}

erase_one_file() {
    local f="$1"
    if [ "$MODE" = "shred" ]; then
        shred -n "$PASSES" -z -u -- "$f" 2>>"$LOG_FILE"
    else
        rm -f -- "$f" 2>>"$LOG_FILE"
    fi
}

erase_target() {
    local t="$1" f d

    if [ -d "$t" ] && [ ! -L "$t" ]; then
        while IFS= read -r -d '' f; do
            if erase_one_file "$f"; then
                ERASED_FILES=$((ERASED_FILES + 1))
            else
                FAILED=$((FAILED + 1))
            fi
        done < <(find "$t" -type f -print0 2>>"$LOG_FILE")

        while IFS= read -r -d '' f; do
            if rm -f -- "$f" 2>>"$LOG_FILE"; then
                ERASED_OTHER=$((ERASED_OTHER + 1))
            else
                FAILED=$((FAILED + 1))
            fi
        done < <(find "$t" ! -type d ! -type f -print0 2>>"$LOG_FILE")

        while IFS= read -r -d '' d; do
            if rmdir -- "$d" 2>>"$LOG_FILE"; then
                ERASED_DIRS=$((ERASED_DIRS + 1))
            else
                FAILED=$((FAILED + 1))
            fi
        done < <(find "$t" -depth -type d -print0 2>>"$LOG_FILE")
    else
        if erase_one_file "$t"; then
            ERASED_FILES=$((ERASED_FILES + 1))
        else
            FAILED=$((FAILED + 1))
        fi
    fi
}

trim_mount() {
    local mnt="$1"
    if command -v fstrim >/dev/null 2>&1; then
        if fstrim -- "$mnt" 2>>"$LOG_FILE"; then
            log "fstrim auf $mnt ausgeführt (SSD-TRIM)."
        else
            log "Hinweis: 'sudo fstrim $mnt' (oder fstrim.timer) für SSD-TRIM ausführen."
        fi
    else
        log "Hinweis: fstrim nicht installiert — TRIM übernimmt ggf. fstrim.timer (systemctl status fstrim.timer)."
    fi
}

confirm_erase() {
    local t reply=""

    if [ "$DRY_RUN" = "yes" ] || [ "$ASSUME_YES" = "yes" ]; then
        return 0
    fi
    if [ ! -t 0 ]; then
        die "Kein TTY für die Rückfrage — mit --yes bestätigen."
    fi

    echo "── Folgende Ziele werden UNWIDERRUFLICH gelöscht ──"
    for t in "${RESOLVED[@]}"; do
        echo "  - $t  ($(describe_target "$t"))"
    done
    printf "Zur Bestätigung 'ERASEN' eingeben: "
    read -r reply || true
    if [ "$reply" != "ERASEN" ]; then
        die "Abgebrochen — keine Bestätigung ('$reply')."
    fi
    log "Bestätigung erhalten."
}

# ---------------------------------------------------------------------------
# Ablauf
# ---------------------------------------------------------------------------
if [ "$MODE" = "shred" ]; then
    log "Modus: shred · Pässe: $PASSES · dry-run: $DRY_RUN"
else
    log "Modus: fast (unlink + sync) · dry-run: $DRY_RUN"
fi
log "Logdatei: $LOG_FILE"

for t in "${TARGETS[@]}"; do
    validate_target "$t"
    RESOLVED+=("$(realpath -m -- "$t")")
done

log "── Plane $(printf '%d' "${#RESOLVED[@]}") Ziel(e):"
for t in "${RESOLVED[@]}"; do
    log "   - $t  ($(describe_target "$t"))"
done

confirm_erase

for t in "${RESOLVED[@]}"; do
    log "── Ziel: $t"
    advise_target "$t"

    mnt="$(findmnt -n -o TARGET --target "$t" 2>/dev/null | head -n 1 || true)"
    if [ -n "$mnt" ]; then
        MOUNTS+=("$mnt")
    fi

    if [ "$DRY_RUN" = "yes" ]; then
        log "[dry-run] würde löschen: $t  ($(describe_target "$t"))"
        continue
    fi

    erase_target "$t"

    if [ -e "$t" ] || [ -L "$t" ]; then
        warn "Ziel existiert nach dem Löschen noch: $t"
        FAILED=$((FAILED + 1))
    else
        log "gelöscht: $t"
    fi
done

if [ "$DRY_RUN" = "yes" ]; then
    log "── dry-run beendet — nichts wurde geändert. Log: $LOG_FILE"
else
    sync
    if [ "${#MOUNTS[@]}" -gt 0 ]; then
        while IFS= read -r mnt; do
            trim_mount "$mnt"
        done < <(printf '%s\n' "${MOUNTS[@]}" | sort -u)
    fi
    log "── Ergebnis: ${ERASED_FILES} Datei(en), ${ERASED_OTHER} Link(s)/Spezial, ${ERASED_DIRS} Verzeichnis(se), Fehler: ${FAILED}"
fi

if [ "$FAILED" -gt 0 ]; then
    exit 1
fi
