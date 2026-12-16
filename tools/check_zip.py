"""Verify paths, runtime entry points and metadata in the release ZIP."""
from pathlib import PurePosixPath
from sys import argv
from zipfile import ZipFile

with ZipFile(argv[1]) as archive:
    entries = archive.namelist()
    assert len(entries) == len(set(entries))
    for entry in entries:
        path = PurePosixPath(entry)
        info = archive.getinfo(entry)
        assert not path.is_absolute() and ".." not in path.parts and "\\" not in entry
        assert path.parts[0] == "iran-payment-gateways"
        assert not set(path.parts) & {".git", "tests", "node_modules", ".env", "__pycache__", "vendor"}
        assert info.external_attr >> 28 == 8   # regular Unix file
    for path in ["iran-payment-gateways.php", "readme.txt", "LICENSE", "build/admin.js", "build/admin.asset.php", "build/blocks.js", "build/blocks.asset.php", "uninstall.php"]:
        assert f"iran-payment-gateways/{path}" in entries
    assert archive.testzip() is None
print(f"Verified {len(entries)} release files")
