"""Build responsive WebP files for public catalogue images. Run after uploads."""
from hashlib import sha256
from io import BytesIO
import json
import os
from pathlib import Path
import tempfile

from PIL import Image, ImageOps, features

ROOT = Path(__file__).resolve().parents[1]
STORE = ROOT / "storage/app/public"
OUT = STORE / "mts-webp"
INDEX = ROOT / "storage/app/mts-webp.json"
WIDTHS = {"banners": [400, 640, 800, 1280, 1600],
          "categories": [128, 192, 320, 448], "products": [160, 256, 384, 512, 768]}
VERSION = 1


def publish(path, content):
    with tempfile.NamedTemporaryFile(dir=path.parent, delete=False) as file:
        file.write(content)
    temp = Path(file.name)
    temp.chmod(0o644)
    os.replace(temp, path)


def encode(path, widths):
    result = {}
    with Image.open(path) as source:
        if getattr(source, "is_animated", False) or source.width * source.height > 24000000:
            print("Skip animated or oversized source", path)
            return result
        image = ImageOps.exif_transpose(source)
        image = image.convert("RGBA" if "A" in image.getbands() or "transparency" in image.info else "RGB")
        for w in sorted({min(width, image.width) for width in widths}):
            resized = image.resize((w, max(1, round(w * image.height / image.width))), Image.Resampling.LANCZOS)
            stream = BytesIO()
            resized.save(stream, "WEBP", quality=82, method=4)
            data = stream.getvalue()
            if len(data) >= path.stat().st_size:
                continue
            name = sha256(data).hexdigest()[:32] + ".webp"
            if not (OUT / name).is_file():
                publish(OUT / name, data)
            result[str(w)] = name
    # Do not force browsers onto a thumbnail if high-resolution conversion was larger.
    if str(min(widths[-1], image.width)) not in result:
        return {}
    return result


def main():
    if not STORE.is_dir() or not features.check("webp"):
        raise SystemExit("Check storage/app/public and Pillow WebP support.")
    OUT.mkdir(exist_ok=True)
    previous = json.loads(INDEX.read_text()) if INDEX.exists() else {}
    index = {}
    count = 0
    for folder, widths in WIDTHS.items():
        for path in sorted((STORE / folder).rglob("*")):
            if path.suffix.lower() not in {".jpg", ".jpeg", ".png", ".webp"} or not path.is_file():
                continue
            if path.is_symlink() or not path.resolve().is_relative_to((STORE / folder).resolve()):
                continue
            key = path.relative_to(STORE).as_posix()
            info = path.stat()
            stamp = [VERSION, info.st_mtime_ns, info.st_size]
            old = previous.get(key, {})
            if old.get("stamp") == stamp and all((OUT / f).is_file() for f in old["files"].values()):
                index[key] = old
                continue
            try:
                files = encode(path, widths)
            except (ValueError, OSError, Image.DecompressionBombError) as error:
                print("Using original", key, error)
                continue
            index[key] = {"stamp": stamp, "files": files}
            count += 1
    publish(INDEX, json.dumps(index, separators=(",", ":")).encode())
    print("Processed", count, "images. Responsive sources:", sum(bool(v["files"]) for v in index.values()))


if __name__ == "__main__":
    main()
