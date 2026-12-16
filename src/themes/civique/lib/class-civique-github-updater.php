<?php
//
//  class-civique-github-updater.php
//  --
//  Serves WordPress theme and plugin updates from GitHub Releases, so the
//  update UI works without the wordpress.org SVN-backed directory.
//
//  Several packages can live in one repository. Each package is released
//  with its own tag and asset:
//
//      tag:   {slug}-v{version}      e.g. civique-fundraiser-v1.2.0
//      asset: {slug}-{version}.zip   e.g. civique-fundraiser-1.2.0.zip
//
//  This file is copied into every package that needs it. The class name is
//  versioned so two packages that ship different copies can coexist.
//

if (!defined("ABSPATH")) {
	exit();
}

if (!class_exists("Civique_GitHub_Updater_V1")):
	class Civique_GitHub_Updater_V1
	{
		const API_BASE = "https://api.github.com/repos";

		private $type;
		private $slug;
		private $basename;
		private $repository;
		private $legacy_tag_prefix;
		private $cache_ttl;

		/**
		 * @param array $config {
		 *     @type string $type              "theme" or "plugin".
		 *     @type string $slug              Directory name, e.g. "civique".
		 *     @type string $basename          Plugin basename ("dir/file.php") or theme stylesheet.
		 *     @type string $repository        "owner/repo" on GitHub.
		 *     @type string $legacy_tag_prefix Optional extra tag prefix accepted (e.g. "v").
		 *     @type int    $cache_ttl         Seconds to cache the release lookup.
		 * }
		 */
		public function __construct(array $config)
		{
			$this->type = $config["type"] === "plugin" ? "plugin" : "theme";
			$this->slug = $config["slug"];
			$this->basename = $config["basename"] ?? $this->slug;
			$this->repository = $config["repository"];
			$this->legacy_tag_prefix = $config["legacy_tag_prefix"] ?? "";
			$this->cache_ttl = $config["cache_ttl"] ?? 6 * HOUR_IN_SECONDS;

			if ($this->type === "plugin") {
				add_filter("pre_set_site_transient_update_plugins", [
					$this,
					"inject_update",
				]);
				add_filter("plugins_api", [$this, "plugins_api"], 10, 3);
				add_filter("plugin_row_meta", [$this, "plugin_row_meta"], 10, 2);
			} else {
				add_filter("pre_set_site_transient_update_themes", [
					$this,
					"inject_update",
				]);
				add_filter("themes_api", [$this, "themes_api"], 10, 3);
			}

			add_filter(
				"upgrader_source_selection",
				[$this, "fix_source_dir"],
				10,
				4,
			);
			add_filter("http_request_args", [$this, "http_request_args"], 10, 2);
			add_action("upgrader_process_complete", [$this, "clear_cache"]);
		}

		/* ------------------------------------------------------------------
		 * Pure helpers (no WordPress dependencies; unit tested)
		 * ---------------------------------------------------------------- */

		/**
		 * Extracts the version from a release tag, or "" if the tag does not
		 * belong to this package.
		 */
		public static function version_from_tag($tag, $slug, $legacy_prefix = "")
		{
			$prefixes = [$slug . "-v"];
			if ($legacy_prefix !== "") {
				$prefixes[] = $legacy_prefix;
			}

			foreach ($prefixes as $prefix) {
				if (strpos($tag, $prefix) === 0) {
					$version = substr($tag, strlen($prefix));
					if (
						preg_match(
							'/^\d+(\.\d+)*([-+.][0-9A-Za-z.\-+]+)?$/',
							$version,
						)
					) {
						return $version;
					}
				}
			}

			return "";
		}

		/**
		 * Finds the asset named exactly "{slug}-{version}.zip".
		 */
		public static function find_asset($release, $slug, $version)
		{
			$expected = sprintf("%s-%s.zip", $slug, $version);
			foreach ($release["assets"] ?? [] as $asset) {
				if (($asset["name"] ?? "") === $expected) {
					return $asset;
				}
			}

			return null;
		}

		/**
		 * Picks the newest installable release for a package.
		 *
		 * @return array|null Release array with added "_version" and "_asset".
		 */
		public static function select_release(
			array $releases,
			$slug,
			$allow_prerelease,
			$legacy_prefix = "",
		) {
			$best = null;

			foreach ($releases as $release) {
				if (!empty($release["draft"])) {
					continue;
				}
				if (!$allow_prerelease && !empty($release["prerelease"])) {
					continue;
				}

				$version = self::version_from_tag(
					$release["tag_name"] ?? "",
					$slug,
					$legacy_prefix,
				);
				if ($version === "") {
					continue;
				}

				$asset = self::find_asset($release, $slug, $version);
				if (!$asset) {
					continue;
				}

				if (
					$best === null ||
					version_compare($version, $best["_version"], ">")
				) {
					$best = $release;
					$best["_version"] = $version;
					$best["_asset"] = $asset;
				}
			}

			return $best;
		}

		/* ------------------------------------------------------------------
		 * WordPress integration
		 * ---------------------------------------------------------------- */

		public function inject_update($transient)
		{
			if (!is_object($transient)) {
				$transient = new stdClass();
			}

			if (
				empty($transient->checked) ||
				!isset($transient->checked[$this->basename])
			) {
				return $transient;
			}

			$current = (string) $transient->checked[$this->basename];
			$release = $this->get_release($current);
			if (!$release) {
				return $transient;
			}

			if (version_compare($release["_version"], $current, "<=")) {
				return $transient;
			}

			$package = $this->package_url($release);

			if ($this->type === "plugin") {
				$transient->response[$this->basename] = (object) [
					"id" => "github.com/" . $this->repository,
					"slug" => $this->slug,
					"plugin" => $this->basename,
					"new_version" => $release["_version"],
					"url" => $release["html_url"] ?? "",
					"package" => $package,
				];
			} else {
				$transient->response[$this->basename] = [
					"theme" => $this->slug,
					"new_version" => $release["_version"],
					"url" => $release["html_url"] ?? "",
					"package" => $package,
				];
			}

			return $transient;
		}

		public function plugins_api($result, $action, $args)
		{
			if (
				$action !== "plugin_information" ||
				empty($args->slug) ||
				$args->slug !== $this->slug
			) {
				return $result;
			}

			$data = get_plugin_data(
				WP_PLUGIN_DIR . "/" . $this->basename,
				false,
				false,
			);
			$release = $this->get_release($data["Version"] ?? "");
			if (!$release) {
				return $result;
			}

			return (object) [
				"name" => $data["Name"] ?? $this->slug,
				"slug" => $this->slug,
				"version" => $release["_version"],
				"author" => $data["Author"] ?? "",
				"homepage" => $release["html_url"] ?? ($data["PluginURI"] ?? ""),
				"requires" => $data["RequiresWP"] ?? "",
				"requires_php" => $data["RequiresPHP"] ?? "",
				"download_link" => $this->package_url($release),
				"last_updated" => $release["published_at"] ?? "",
				"sections" => [
					"description" => wpautop(esc_html($data["Description"] ?? "")),
					"changelog" => wpautop(esc_html($release["body"] ?? "")),
				],
			];
		}

		public function themes_api($result, $action, $args)
		{
			if (
				$action !== "theme_information" ||
				empty($args->slug) ||
				$args->slug !== $this->slug
			) {
				return $result;
			}

			$theme = wp_get_theme($this->basename);
			$release = $this->get_release((string) $theme->get("Version"));
			if (!$release) {
				return $result;
			}

			return (object) [
				"name" => $theme->get("Name"),
				"slug" => $this->slug,
				"version" => $release["_version"],
				"author" => sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url($theme->get("AuthorURI")),
					esc_html($theme->get("Author")),
				),
				"homepage" => $release["html_url"] ?? $theme->get("ThemeURI"),
				"requires" => $theme->get("RequiresWP"),
				"requires_php" => $theme->get("RequiresPHP"),
				"download_link" => $this->package_url($release),
				"last_updated" => $release["published_at"] ?? "",
				"sections" => [
					"description" => wpautop(esc_html($release["body"] ?? "")),
				],
			];
		}

		public function plugin_row_meta($links, $file)
		{
			if ($file === $this->basename) {
				$links[] = sprintf(
					'<a href="%s">%s</a>',
					esc_url("https://github.com/" . $this->repository . "/releases"),
					esc_html__("Releases", "default"),
				);
			}

			return $links;
		}

		/**
		 * Makes sure the extracted package folder matches the slug, so the
		 * update replaces the installed copy instead of adding a new one.
		 */
		public function fix_source_dir(
			$source,
			$remote_source,
			$upgrader,
			$hook_extra,
		) {
			global $wp_filesystem;

			$key = $this->type === "plugin" ? "plugin" : "theme";
			if (
				empty($hook_extra[$key]) ||
				$hook_extra[$key] !== $this->basename
			) {
				return $source;
			}

			$source = trailingslashit($source);
			if (basename($source) === $this->slug) {
				return $source;
			}

			$target = trailingslashit($remote_source) . $this->slug . "/";
			if ($wp_filesystem && $wp_filesystem->move($source, $target, true)) {
				return $target;
			}

			return $source;
		}

		public function http_request_args($args, $url)
		{
			$host = parse_url($url, PHP_URL_HOST);
			if ($host !== "api.github.com") {
				return $args;
			}

			if (empty($args["headers"]) || !is_array($args["headers"])) {
				$args["headers"] = [];
			}
			if (empty($args["headers"]["User-Agent"])) {
				$args["headers"]["User-Agent"] = "civique-github-updater";
			}

			// optional token for private repositories; only sent to the API host
			$token = $this->token();
			if ($token !== "") {
				$args["headers"]["Authorization"] = "Bearer " . $token;
				if (strpos($url, "/releases/assets/") !== false) {
					$args["headers"]["Accept"] = "application/octet-stream";
				}
			}

			return $args;
		}

		public function clear_cache()
		{
			delete_site_transient($this->cache_key());
			delete_site_transient($this->cache_key() . "_pre");
		}

		/* ------------------------------------------------------------------
		 * Internals
		 * ---------------------------------------------------------------- */

		private function token()
		{
			return defined("CIVIQUE_GITHUB_TOKEN") && CIVIQUE_GITHUB_TOKEN
				? (string) CIVIQUE_GITHUB_TOKEN
				: "";
		}

		private function cache_key()
		{
			return "civique_gh_release_" . $this->slug;
		}

		private function package_url($release)
		{
			$asset = $release["_asset"];

			// private assets must be fetched through the API with the token
			if ($this->token() !== "" && !empty($asset["url"])) {
				return $asset["url"];
			}

			return $asset["browser_download_url"] ?? "";
		}

		private function allow_prerelease($current_version)
		{
			if (
				defined("CIVIQUE_GITHUB_PRERELEASES") &&
				CIVIQUE_GITHUB_PRERELEASES
			) {
				return true;
			}

			// sites already running a pre-release follow the pre-release channel
			return strpos((string) $current_version, "-") !== false;
		}

		private function get_release($current_version)
		{
			$allow_prerelease = $this->allow_prerelease($current_version);
			$key = $this->cache_key() . ($allow_prerelease ? "_pre" : "");

			$force =
				is_admin() &&
				isset($_GET["force-check"]) && // phpcs:ignore WordPress.Security.NonceVerification
				current_user_can("update_core");

			if (!$force) {
				$cached = get_site_transient($key);
				if ($cached !== false) {
					return $cached ?: null;
				}
			}

			$releases = $this->fetch_releases();
			if ($releases === null) {
				// remember failures briefly so a GitHub outage or rate limit isn't hammered
				set_site_transient($key, "", 5 * MINUTE_IN_SECONDS);
				return null;
			}

			$release = self::select_release(
				$releases,
				$this->slug,
				$allow_prerelease,
				$this->legacy_tag_prefix,
			);
			set_site_transient($key, $release ?: "", $this->cache_ttl);

			return $release;
		}

		private function fetch_releases()
		{
			$response = wp_remote_get(
				sprintf(
					"%s/%s/releases?per_page=50",
					self::API_BASE,
					$this->repository,
				),
				[
					"timeout" => 10,
					"headers" => [
						"Accept" => "application/vnd.github+json",
						"User-Agent" => "civique-github-updater",
					],
				],
			);

			if (
				is_wp_error($response) ||
				wp_remote_retrieve_response_code($response) !== 200
			) {
				return null;
			}

			$decoded = json_decode(wp_remote_retrieve_body($response), true);

			return is_array($decoded) ? $decoded : null;
		}
	}
endif;
