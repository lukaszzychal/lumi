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

:80 {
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
		try_files {path} {path}/index.html /200.html
		file_server
	}
}
