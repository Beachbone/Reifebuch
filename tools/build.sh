#!/bin/sh
# Builds the installable ZIP of ReifeBuch 2: the files of reifebuch2/ at the
# root of the archive (WBCE expects info.php there).
set -e
root=$(cd "$(dirname "$0")/.." && pwd)
version=$(sed -n "s/^\$module_version *= *'\([^']*\)'.*/\1/p" "$root/reifebuch2/info.php")
mkdir -p "$root/dist"
out="$root/dist/reifebuch2-$version.zip"
rm -f "$out"
cd "$root/reifebuch2"
if command -v zip >/dev/null 2>&1; then
    zip -q -r -X "$out" . -x '*.DS_Store' -x '*~'
else
    # fallback without the zip tool
    python3 -I -c 'import os,sys,zipfile
with zipfile.ZipFile(sys.argv[1],"w",zipfile.ZIP_DEFLATED) as z:
    for d,_,fs in sorted(os.walk(".")):
        for f in sorted(fs):
            if f==".DS_Store" or f.endswith("~"): continue
            p=os.path.join(d,f); z.write(p, os.path.relpath(p,"."))' "$out"
fi
echo "$out"
