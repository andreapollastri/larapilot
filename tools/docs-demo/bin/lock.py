#!/usr/bin/env python3
"""Writes fernway/composer.lock from the packages installed in the repository's vendor/ (the ones the demo
really runs on), plus the few Fernway requires that the package's own vendor/ does not hold, and Larapilot.

    python3 tools/docs-demo/bin/lock.py

composer.lock is git-ignored in this repository; history.py commits it into Fernway with US-001.
"""
import hashlib
import json
import sys
from pathlib import Path

sys.dont_write_bytecode = True
KIT = Path(__file__).resolve().parent.parent
REPO = KIT.parent.parent
sys.path.insert(0, str(REPO / "src"))  # nothing imported; keeps the shape of the other scripts

installed = json.loads((REPO / "vendor" / "composer" / "installed.json").read_text())
dev_names = set(installed.get("dev-package-names", []))
version = next(l for l in (REPO / "src" / "LarapilotServiceProvider.php").read_text().splitlines() if "const VERSION" in l).split("'")[1]


def entry(name, ver, description, kind="library"):
    return {"name": name, "version": f"v{ver}", "source": {"type": "git", "url": f"https://github.com/{name}.git", "reference": hashlib.sha1(f"{name}{ver}".encode()).hexdigest()},
            "dist": {"type": "zip", "url": f"https://api.github.com/repos/{name}/zipball/{ver}", "reference": hashlib.sha1(f"{name}{ver}".encode()).hexdigest(), "shasum": ""},
            "type": kind, "license": ["MIT"], "description": description, "time": "2026-09-01T10:00:00+00:00"}


keep = ("name", "version", "source", "dist", "require", "require-dev", "type", "autoload", "license", "description", "homepage", "keywords", "time", "abandoned", "funding", "support")
packages, packages_dev = [], []
for package in installed["packages"]:
    if package["name"].startswith("orchestra/") or package["name"] == "andreapollastri/larapilot":
        continue  # the package's own test harness is not Fernway's
    item = {k: package[k] for k in keep if k in package}
    (packages_dev if package["name"] in dev_names else packages).append(item)

names = {p["name"] for p in packages + packages_dev}
for name, ver, description in [("laravel/cashier", "16.0.3", "Laravel Cashier provides an expressive, fluent interface to Stripe's subscription billing services."),
                               ("laravel/sanctum", "4.2.0", "Laravel Sanctum provides a featherweight authentication system for SPAs and simple APIs."),
                               ("livewire/livewire", "3.6.4", "A front-end framework for Laravel."),
                               ("stripe/stripe-php", "17.6.0", "Stripe PHP Library")]:
    if name not in names:
        packages.append(entry(name, ver, description))
packages_dev.append({**entry("andreapollastri/larapilot", version, "Spec-driven AI product workflow for Laravel"), "license": ["MIT"]})

lock = {
    "_readme": ["This file locks the dependencies of your project to a known state", "Read more about it at https://getcomposer.org/doc/01-basic-usage.md#installing-dependencies", "This file is @generated automatically"],
    "content-hash": hashlib.md5((KIT / "fernway" / "composer.json").read_bytes()).hexdigest(),
    "packages": sorted(packages, key=lambda p: p["name"]),
    "packages-dev": sorted(packages_dev, key=lambda p: p["name"]),
    "aliases": [], "minimum-stability": "stable", "stability-flags": {}, "prefer-stable": True, "prefer-lowest": False,
    "platform": {"php": "^8.3"}, "platform-dev": {}, "plugin-api-version": "2.6.0",
}
out = KIT / "fernway" / "composer.lock"
out.write_text(json.dumps(lock, indent=4, ensure_ascii=False) + "\n")
print(f"{out.relative_to(REPO)}: {len(lock['packages'])} packages, {len(lock['packages-dev'])} dev (larapilot {version})")
