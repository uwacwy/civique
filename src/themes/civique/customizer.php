<?php

// require_once "../vendor/autoload.php";

if (!function_exists("civique_get_theme_mod")):
	function civique_get_theme_mod()
	{
		$key = implode("__", ["civique", ...func_get_args()]);
		$value = get_theme_mod($key);
		if (defined("WP_DEBUG") && WP_DEBUG) {
			error_log(
				sprintf("civique_get_theme_mod: key='%s' => '%s'", $key, $value),
			);
		}
		return $value;
	}
endif;

if (!function_exists("civique_automatic_updates_complete")):
	function civique_automatic_updates_complete($results)
	{
		error_log(json_encode($results, JSON_PRETTY_PRINT));
		// clear theme mod cache after theme update
		wp_cache_delete("theme_mods_" . get_option("stylesheet"), "theme-mods");
	}

	// automatic_updates_complete
	add_action("after_switch_theme", "civique_automatic_updates_complete");
endif;

function civique_design_defaults()
{
	return [
		"primary_color" => "#3d5ba9",
		"logo" => get_theme_file_uri("css/img/brand_logo.png"),
		"donate_color" => "#d0b87b",
	];
}

function civique_customizer_color($value)
{
	$value = is_string($value) ? trim($value) : "";
	return $value === "" ? "" : sanitize_hex_color("#" . ltrim($value, "#"));
}

function civique_customizer_url($value)
{
	return is_string($value) ? esc_url_raw(trim($value), ["http", "https"]) : "";
}

function civique_header_logo_url()
{
	return civique_customizer_url(civique_get_theme_mod("header", "logo")) ?:
		civique_design_defaults()["logo"];
}

if (!function_exists("civique_custom_css")):
	function civique_custom_css()
	{
		$hex_to_rgb = static function (string $hex): array {
			$hex = ltrim($hex, "#");
			if (strlen($hex) === 3) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			return [
				hexdec(substr($hex, 0, 2)),
				hexdec(substr($hex, 2, 2)),
				hexdec(substr($hex, 4, 2)),
			];
		};

		$rgb_to_hsl = static function (int $r, int $g, int $b): array {
			$r /= 255;
			$g /= 255;
			$b /= 255;
			$max = max($r, $g, $b);
			$min = min($r, $g, $b);
			$l = ($max + $min) / 2;
			if ($max === $min) {
				return [0.0, 0.0, $l];
			}
			$d = $max - $min;
			$s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
			if ($max === $r) {
				$h = ($g - $b) / $d + ($g < $b ? 6 : 0);
			} elseif ($max === $g) {
				$h = ($b - $r) / $d + 2;
			} else {
				$h = ($r - $g) / $d + 4;
			}
			$h /= 6;
			return [$h, $s, $l];
		};

		$hsl_to_rgb = static function (float $h, float $s, float $l): array {
			if ($s === 0.0) {
				$val = (int) round($l * 255);
				return [$val, $val, $val];
			}
			$q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
			$p = 2 * $l - $q;
			$convert = static function (float $p, float $q, float $t): float {
				if ($t < 0) {
					$t += 1;
				}
				if ($t > 1) {
					$t -= 1;
				}
				if ($t < 1 / 6) {
					return $p + ($q - $p) * 6 * $t;
				}
				if ($t < 1 / 2) {
					return $q;
				}
				if ($t < 2 / 3) {
					return $p + ($q - $p) * (2 / 3 - $t) * 6;
				}
				return $p;
			};
			$r = $convert($p, $q, $h + 1 / 3);
			$g = $convert($p, $q, $h);
			$b = $convert($p, $q, $h - 1 / 3);
			return [
				(int) round($r * 255),
				(int) round($g * 255),
				(int) round($b * 255),
			];
		};

		$adjust_lightness = static function (string $hex, float $delta) use (
			$hex_to_rgb,
			$rgb_to_hsl,
			$hsl_to_rgb,
		): string {
			[$r, $g, $b] = $hex_to_rgb($hex);
			[$h, $s, $l] = $rgb_to_hsl($r, $g, $b);
			$l = max(0.0, min(1.0, $l + $delta));
			[$nr, $ng, $nb] = $hsl_to_rgb($h, $s, $l);
			return sprintf("#%02X%02X%02X", $nr, $ng, $nb);
		};

		$with_alpha = static function (string $hex, float $alpha) use (
			$hex_to_rgb,
		): string {
			[$r, $g, $b] = $hex_to_rgb($hex);
			$alpha = max(0.0, min(1.0, $alpha));
			return sprintf("rgba(%d, %d, %d, %.2F)", $r, $g, $b, $alpha);
		};

		$defaults = civique_design_defaults();
		$vars = [];
		$primary = civique_customizer_color(
			civique_get_theme_mod("colors", "primary"),
		);
		$link = civique_customizer_color(civique_get_theme_mod("colors", "link"));
		$button = civique_customizer_color(
			civique_get_theme_mod("colors", "button"),
		);
		if ($primary && strcasecmp($primary, $defaults["primary_color"]) === 0) {
			$primary = "";
		}
		if ($primary) {
			$vars["--civique-primary-color"] = $primary;
		}
		if ($link) {
			$vars["--civique-link-color"] = $link;
		}
		if ($button) {
			$vars["--civique-button-background"] = $button;
		}

		$button_base = $button ?: $primary;
		if ($button_base) {
			$foreground = static function ($background) use ($hex_to_rgb) {
				$channels = array_map(static function ($channel) {
					$channel /= 255;
					return $channel <= 0.04045
						? $channel / 12.92
						: (($channel + 0.055) / 1.055) ** 2.4;
				}, $hex_to_rgb($background));
				$luminance =
					0.2126 * $channels[0] +
					0.7152 * $channels[1] +
					0.0722 * $channels[2];
				return 1.05 / ($luminance + 0.05) >= ($luminance + 0.05) / 0.05
					? "#fff"
					: "#000";
			};
			$hover = $adjust_lightness($button_base, 0.1);
			$active = $adjust_lightness($button_base, -0.1);
			$vars["--civique-palette-button-text"] = $foreground($button_base);
			$vars["--civique-palette-button-hover"] = $hover;
			$vars["--civique-palette-button-hover-text"] = $foreground($hover);
			$vars["--civique-palette-button-active"] = $active;
			$vars["--civique-palette-button-active-text"] = $foreground($active);
			$vars["--civique-palette-button-border"] = $active;
		}

		$header = civique_customizer_color(
			civique_get_theme_mod("header", "background_color"),
		);
		if ($header) {
			$vars["--civique-header-background-color"] = $header;
		}
		$header_base = $header ?: $primary;
		if ($header_base) {
			$vars["--civique-header-background-dark-10"] = $adjust_lightness(
				$header_base,
				-0.1,
			);
			$vars["--civique-header-background-dark-20"] = $adjust_lightness(
				$header_base,
				-0.2,
			);
			$vars["--civique-header-background-light-10"] = $adjust_lightness(
				$header_base,
				0.1,
			);
			$vars["--civique-header-background-light-20"] = $adjust_lightness(
				$header_base,
				0.2,
			);
			$vars["--civique-header-background-transparent-07"] = $with_alpha(
				$header_base,
				0.93,
			);
		}

		$donate = civique_customizer_color(
			civique_get_theme_mod("non_profit", "donate_button_color"),
		);
		if ($donate && strcasecmp($donate, $defaults["donate_color"]) !== 0) {
			$vars["--civique-donate-button-color"] = $donate;
		}

		$logo = civique_header_logo_url();
		if ($logo !== $defaults["logo"]) {
			$css_url = strtr($logo, [
				"\\" => "%5C",
				'"' => "%22",
				"<" => "%3C",
				">" => "%3E",
			]);
			$vars["--civique-header-logo-image"] = 'url("' . $css_url . '")';
			$attachment_id = attachment_url_to_postid($logo);
			$size = $attachment_id
				? wp_get_attachment_metadata($attachment_id)
				: false;
			if (!empty($size["width"]) && !empty($size["height"])) {
				$width = min(
					150,
					$size["width"],
					(75 * $size["width"]) / $size["height"],
				);
				$vars["--civique-header-logo-width"] =
					max(1, (int) round($width)) . "px";
			}
		}

		if ($vars) {
			$lines = [];
			foreach ($vars as $name => $value) {
				$lines[] = "$name: $value;";
			}
			wp_add_inline_style(
				"civique",
				":root {\n" . implode("\n", $lines) . "\n}",
			);
		}
	}
	add_action("wp_enqueue_scripts", "civique_custom_css", 20);
endif;

if (!function_exists("civique_customizer")):
	function civique_customizer($wp_customize)
	{
		$civique_offset = 200;
		$defaults = civique_design_defaults();

		$sections = [
			"colors" => [
				"title" => __("Civique Colors", "civique"),
				"controls" => [
					"primary" => [
						"cls" => WP_Customize_Color_Control::class,
						"label" => __("Primary Color", "civique"),
						"default" => $defaults["primary_color"],
						"sanitize" => "civique_customizer_color",
					],
					"link" => [
						"cls" => WP_Customize_Color_Control::class,
						"label" => __("Link Color", "civique"),
						"default" => "",
						"sanitize" => "civique_customizer_color",
						"description" => __(
							"Leave blank to use the primary color. Choose a color that is readable against your page background.",
							"civique",
						),
					],
					"button" => [
						"cls" => WP_Customize_Color_Control::class,
						"label" => __("Button Color", "civique"),
						"default" => "",
						"sanitize" => "civique_customizer_color",
						"description" => __(
							"Leave blank to use the primary color. Button text automatically switches between black and white for contrast.",
							"civique",
						),
					],
					"header_background_color" => [
						"setting_id" => "civique__header__background_color",
						"cls" => WP_Customize_Color_Control::class,
						"label" => __("Header Background Color", "civique"),
						"default" => "",
						"sanitize" => "civique_customizer_color",
						"description" => __(
							"Leave blank to use the primary color.",
							"civique",
						),
					],
				],
			],
			"header" => [
				"title" => __("Civique Header", "civique"),
				"controls" => [
					"logo" => [
						"cls" => WP_Customize_Image_Control::class,
						"label" => __("Header Logo", "civique"),
						"default" => $defaults["logo"],
						"sanitize" => "civique_customizer_url",
						"description" => __(
							"Clear to restore the bundled logo.",
							"civique",
						),
					],
					"display_text" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Header Text (blank for Site Name)", "civique"),
						"default" => "",
					],
				],
			],

			"contact" => [
				"title" => __("Civique Contact", "civique"),
				"controls" => [
					"contact_phone" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Phone Number", "civique"),
						"default" => "",
					],
				],
			],

			"social" => [
				"title" => __("Civique Social", "civique"),
				"controls" => [
					"facebook" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Facebook URL", "civique"),
						"default" => "",
					],
					"twitter" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Twitter Username", "civique"),
						"default" => "",
					],
					"instagram" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Instagram Username", "civique"),
						"default" => "",
					],
					"email" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Contact Email Address", "civique"),
						"default" => "",
					],
				],
			],

			"location" => [
				"title" => __("Civique Location", "civique"),
				"controls" => [
					"address_1" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Address 1", "civique"),
						"default" => "",
					],
					"address_2" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Address 2", "civique"),
						"default" => "",
					],
					"city" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("City", "civique"),
						"default" => "",
					],
					"state" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("State", "civique"),
						"default" => "",
					],
					"postal_code" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Postal Code", "civique"),
						"default" => "",
					],
				],
			],

			"non_profit" => [
				"title" => __("Civique Non-Profit", "civique"),
				"controls" => [
					"donate_url" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("Donation URL (blank to hide)", "civique"),
						"default" => "",
						"sanitize" => "civique_customizer_url",
					],
					"donate_button_color" => [
						"cls" => WP_Customize_Color_Control::class,
						"label" => __("Donation Button Color", "civique"),
						"default" => $defaults["donate_color"],
						"sanitize" => "civique_customizer_color",
					],
					"ein" => [
						"cls" => WP_Customize_Control::class,
						"label" => __("EIN", "civique"),
						"default" => "",
					],
				],
			],
		];

		$theme_slug = "civique";

		// add settings
		foreach ($sections as $section_slug => $section) {
			foreach ($section["controls"] as $setting_slug => $control) {
				$setting_default = $control["default"];
				$fully_qualified_setting_slug =
					$control["setting_id"] ??
					implode("__", ["civique", $section_slug, $setting_slug]);
				if (defined("WP_DEBUG") && WP_DEBUG) {
					error_log(
						sprintf(
							"civique_customizer: adding setting %s => '%s'",
							$fully_qualified_setting_slug,
							$setting_default,
						),
					);
				}
				$wp_customize->add_setting($fully_qualified_setting_slug, [
					"default" => $setting_default,
					"transport" => "refresh",
					"sanitize_callback" =>
						$control["sanitize"] ?? "sanitize_text_field",
				]);
			}
		}
		$section_idx = 0;
		foreach ($sections as $section_slug => $section) {
			$fully_qualified_section_slug = implode("__", [
				$theme_slug,
				$section_slug,
			]);
			$wp_customize->add_section($fully_qualified_section_slug, [
				"title" => $section["title"],
				"priority" => $section_idx * 10 + $civique_offset,
			]);

			$setting_idx = 0;
			foreach ($section["controls"] as $setting_slug => $control) {
				$cls = $control["cls"] ?? WP_Customize_Control::class;
				$label =
					$control["label"] ??
					ucfirst(str_replace("_", " ", $setting_slug));

				$fully_qualified_setting_slug =
					$control["setting_id"] ??
					implode("__", [$theme_slug, $section_slug, $setting_slug]);

				$fully_qualified_control_slug = implode("__", [
					$theme_slug,
					$section_slug,
					"ctl",
					$setting_slug,
				]);

				$wp_customize->add_control(
					new $cls($wp_customize, $fully_qualified_control_slug, [
						"label" => $label,
						"description" => $control["description"] ?? "",
						"section" => $fully_qualified_section_slug,
						"settings" => $fully_qualified_setting_slug,
						"priority" => $setting_idx,
					]),
				);
				$setting_idx++;
			}

			$section_idx++;
		}

		// $wp_customize->add_section("civique_colors", [
		// 	"title" => __("Civique Header (colors, logo, etc)", "civique"),
		// 	"priority" => 1 + $civique_offset,
		// ]);
		// $wp_customize->add_section("civique_contact", [
		// 	"title" => __("Civique Contact", "civique"),
		// 	"priority" => 2 + $civique_offset,
		// ]);
		// $wp_customize->add_section("civique_social", [
		// 	"title" => __("Civique Social", "civique"),
		// 	"priority" => 4 + $civique_offset,
		// ]);
		// $wp_customize->add_section("civique_location", [
		// 	"title" => __("Civique Location", "civique"),
		// 	"priority" => 3 + $civique_offset,
		// ]);
		// $wp_customize->add_section("civique_non_profit", [
		// 	"title" => __("Civique Non-Profit", "civique"),
		// 	"priority" => 5 + $civique_offset,
		// ]);
	}
	add_action("customize_register", "civique_customizer");
endif;
