# Web container of A4 (docker-compose.server.yml): static Nuxt build plus the customer API of the A2 WordPress
# under the same origin (ADR 0002). Only /wp-json/lumi-client/ passes; the rest of the A2 API stays on its own host.
{
	admin off
	auto_https off
	# The public Caddy sits in front on the Docker network. Trusting it keeps the visitor's address in
	# X-Forwarded-For (otherwise Caddy replaces it with the proxy's), so A2 Apache (mod_remoteip) sets
	# REMOTE_ADDR to the visitor and the per-address limits count each visitor, not one shared proxy.
	servers {
		trusted_proxies static private_ranges
	}
}

# Shared by normal responses and error pages (handle_errors), so a 404 carries the same headers.
(app_headers) {
	import /etc/caddy/csp.caddy
	header {
		X-Robots-Tag "noindex, nofollow"
		X-Content-Type-Options "nosniff"
		Referrer-Policy "strict-origin-when-cross-origin"
		Permissions-Policy "camera=(), microphone=(), geolocation=(), payment=(), usb=()"
		Cross-Origin-Opener-Policy "same-origin"
		X-Frame-Options "DENY"
		-Server
	}
}

:80 {
	import app_headers

	handle /wp-json/lumi-client/* {
		reverse_proxy lumi-rezerwacje-wordpress-1:80
	}
	handle /wp-json/* {
		respond 404
	}
	handle {
		root * /srv/site
		header /_nuxt/* Cache-Control "public, max-age=31536000, immutable"
		header /sw.js Cache-Control "no-cache"
		# Every route is prerendered ({path}/index.html), so no SPA fallback: an unknown address is a real 404.
		try_files {path} {path}/index.html
		file_server
	}

	handle_errors 404 {
		import app_headers
		root * /srv/site
		rewrite * /404.html
		file_server {
			status 404
		}
	}
}
