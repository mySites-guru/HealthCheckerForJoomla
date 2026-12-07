#!/usr/bin/env python3
"""
Health Checker for Joomla - Joomla changelog XML generator

Converts docs/USER/changelog.md (written by changelog.sh from the GitHub releases)
into the Joomla changelog format at website/public/update/changelog.xml.

Joomla reads this file through the <changelogurl> in the installation manifests and
in every <update> entry of the update-server XML, and shows the entry whose
<version> equals the version on offer (exact version_compare match, so the version
string is copied from the release tag as it is). Every item is wrapped in CDATA as
plain text: Joomla 5 and 6.2.0 split a plain <item> into several bullets at each
entity or non-ASCII character.

Docs: https://manual.joomla.org/docs/building-extensions/install-update/installation/changelogs/
"""

import re
import sys
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parent.parent
SOURCE = PROJECT_ROOT / "docs/USER/changelog.md"
OUTPUT = PROJECT_ROOT / "website/public/update/changelog.xml"

ELEMENT = "pkg_healthchecker"
TYPE = "package"

# Release-note prefix -> Joomla changelog group
GROUPS = {
    "security": "security",
    "fix": "fix",
    "fixed": "fix",
    "feature": "addition",
    "performance": "change",
    "internal": "change",
}
# Joomla's display order, security first
ORDER = ["security", "fix", "language", "addition", "change", "remove", "note"]

VERSION_RE = re.compile(r"^### \[(?P<version>[0-9][^\]]*)\]")
ITEM_RE = re.compile(r"^- (?P<breaking>\*\*BREAKING\*\* )?(?:\[(?P<prefix>[A-Za-z]+)\] )?(?P<text>.+)$")


def plain(text: str) -> str:
    """Markdown to plain text: links keep their label, code keeps its content."""
    text = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", text)
    text = text.replace("**", "").replace("`", "")
    return text.strip()


def cdata(text: str) -> str:
    return "<![CDATA[" + text.replace("]]>", "]]]]><![CDATA[>") + "]]>"


def parse(markdown: str) -> list[tuple[str, dict[str, list[str]]]]:
    releases: list[tuple[str, dict[str, list[str]]]] = []
    for line in markdown.splitlines():
        match = VERSION_RE.match(line)
        if match:
            releases.append((match.group("version"), {}))
            continue
        if not releases:
            continue
        match = ITEM_RE.match(line.strip())
        if not match:
            continue
        text = plain(match.group("text"))
        prefix = (match.group("prefix") or "").lower()
        group = GROUPS.get(prefix, "note")
        if match.group("breaking"):
            group = "change"
            text = "Breaking change: " + text
        releases[-1][1].setdefault(group, []).append(text)
    return releases


def render(releases: list[tuple[str, dict[str, list[str]]]]) -> str:
    out = ['<?xml version="1.0" encoding="utf-8"?>', "<changelogs>"]
    for version, groups in releases:
        out += [
            "    <changelog>",
            f"        <element>{ELEMENT}</element>",
            f"        <type>{TYPE}</type>",
            f"        <version>{version}</version>",
        ]
        for group in ORDER:
            if group not in groups:
                continue
            out.append(f"        <{group}>")
            out += [f"            <item>{cdata(item)}</item>" for item in groups[group]]
            out.append(f"        </{group}>")
        out.append("    </changelog>")
    out.append("</changelogs>")
    return "\n".join(out) + "\n"


def main() -> int:
    releases = parse(SOURCE.read_text(encoding="utf-8"))
    if not releases:
        print(f"ERROR: no releases found in {SOURCE}", file=sys.stderr)
        return 1
    OUTPUT.write_text(render(releases), encoding="utf-8")
    print(f"Joomla changelog XML written: {OUTPUT} ({len(releases)} releases)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
