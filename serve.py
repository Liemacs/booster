"""Server local pentru Booster: ca `python3 -m http.server`, dar fără cache.

Browserul altfel păstrează CSS-ul și JavaScript-ul vechi între reîncărcări, iar
o modificare nu se vede până la un reload forțat. O adresă care nu există
primește 404.html, cu statusul 404, ca pe hosting.
Rulare: python3 serve.py [port]
"""

import functools
import http.server
import os
import sys

PORT = int(sys.argv[1]) if len(sys.argv) > 1 else 8090
ROOT = os.path.dirname(os.path.abspath(__file__))


class NoCacheHandler(http.server.SimpleHTTPRequestHandler):
    def end_headers(self):
        self.send_header("Cache-Control", "no-store")
        super().end_headers()

    def send_head(self):
        # Fără 304: fiecare cerere primește fișierul de pe disc, chiar dacă
        # browserul trimite If-Modified-Since.
        for header in ("If-Modified-Since", "If-None-Match"):
            if header in self.headers:
                del self.headers[header]
        return super().send_head()

    def send_error(self, code, message=None, explain=None):
        page = os.path.join(ROOT, "404.html")
        if code != 404 or not os.path.isfile(page):
            return super().send_error(code, message, explain)
        with open(page, "rb") as file:
            body = file.read()
        self.send_response(404, message)
        self.send_header("Content-Type", "text/html; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        if self.command != "HEAD":
            self.wfile.write(body)


if __name__ == "__main__":
    handler = functools.partial(NoCacheHandler, directory=ROOT)
    with http.server.ThreadingHTTPServer(("", PORT), handler) as server:
        print(f"Booster pe http://localhost:{PORT}")
        server.serve_forever()
