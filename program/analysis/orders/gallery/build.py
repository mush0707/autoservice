#!/usr/bin/env python3
"""AS-005 (TR-692's builder): src/ → index.html, self-contained (opens with no server): the styles and the scripts of src/ inlined. The
examples' pictures are not copied — the page shows them by their own addresses.
   python3 program/analysis/orders/gallery/build.py [--check] [--publish <out.html>]
--check: the built page holds 8–12 examples (each with its source link and two lines), the two recommended, the
flow (D-AS-6) and ChatGPT's block. --publish also writes a copy without the document's own <!doctype>/<html>/<head>/<body> wrappers (an
artifact adds them)."""
import pathlib
import re
import sys

HERE = pathlib.Path(__file__).resolve().parent
SRC = HERE / 'src'


def read(name):
    return (SRC / name).read_text(encoding='utf-8')


def build():
    dark = read('dark.css')
    twice = '@media (prefers-color-scheme: dark) {\n%s}\n%s' % (
        dark.replace('ROOT', ':root:not([data-theme="light"])'), dark.replace('ROOT', ':root[data-theme="dark"]'))
    css = read('page.css')
    assert css.count('/*@DARK@*/') == 1 and 'ROOT' in dark
    out = read('page.html')
    for mark, text in (('/*@CSS@*/', css.replace('/*@DARK@*/', twice)), ('/*@DATA@*/', read('data.js')), ('/*@APP@*/', read('app.js'))):
        assert out.count(mark) == 1, mark
        out = out.replace(mark, text)
    assert '/*@' not in out
    return out


def check(out):
    n = len(re.findall(r"\{id: \d+, name: '", out))
    assert 8 <= n <= 12, n
    assert out.count("src: 'https://") == n and out.count("good: '") == n and out.count("bad: '") == n
    assert len(re.findall(r'rec: [12]\b', out)) == 2 and out.count('<a class="btn" href="#ex-') == 2
    assert 'class="flow"' in out and 'Չդասավորված' in out and 'Վնասված' in out
    assert 'ChatGPT-ի խորհուրդը' in out and 'Որտեղ ենք տարբերվում' in out and out.count('gpt: true') >= 1
    assert 'name="pick"' in out and 'Դուր է գալիս' in out and 'data:image' not in out
    print('check OK: %d examples, 2 recommended, the flow, ChatGPT\'s block, the choice controls' % n)


def main():
    out = build()
    (HERE / 'index.html').write_text(out, encoding='utf-8')
    print('index.html', len(out.encode('utf-8')), 'bytes')
    if '--check' in sys.argv:
        check(out)
    if '--publish' in sys.argv:
        pub = pathlib.Path(sys.argv[sys.argv.index('--publish') + 1])
        body = re.sub(r'<!doctype html>\s*<html[^>]*>\s*<head>\s*', '', out, count=1, flags=re.I)
        body = re.sub(r'<meta charset="utf-8">\s*<meta name="viewport"[^>]*>\s*', '', body, count=1)
        assert '</head>\n<body>\n' in body
        body = body.replace('</head>\n<body>\n', '', 1)
        body = re.sub(r'</body>\s*</html>\s*$', '', body)
        assert body.startswith('<title>') and body.rstrip().endswith('</script>')
        pub.write_text(body, encoding='utf-8')
        print('publish copy', pub, len(body.encode('utf-8')), 'bytes')


if __name__ == '__main__':
    main()
