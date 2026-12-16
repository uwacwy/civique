<?php
/*
	functions.php
	--
	contains server-side programming logic to be used in theme construction
*/

require "customizer.php";

// registered on every request so WP-Cron update checks can see it
require_once "lib/class-civique-github-updater.php";
new Civique_GitHub_Updater_V1([
	"type" => "theme",
	"slug" => "civique",
	"basename" => "civique",
	"repository" => "uwacwy/civique",
	// releases before per-package tags were tagged "v{version}"
	"legacy_tag_prefix" => "v",
]);

/*
	The fundraiser widgets now ship in the separate "Civique Fundraiser" plugin.
	Warn site owners whose sidebars still contain them.
*/
add_action("admin_notices", function () {
	if (
		!current_user_can("install_plugins") ||
		class_exists("Civique_Fundraiser_Widget", false)
	) {
		return;
	}

	$legacy_widgets = ["civique_fundraiser", "civique_bloomerang_campaign"];
	foreach ($legacy_widgets as $id_base) {
		if (is_active_widget(false, false, $id_base, true)) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				wp_kses_post(
					sprintf(
						/* translators: %s: link to the plugin releases page */
						__(
							'Civique fundraiser widgets have moved to the Civique Fundraiser plugin. <a href="%s">Download and activate the plugin</a> to display them again.',
							"civique",
						),
						esc_url("https://github.com/uwacwy/civique/releases"),
					),
				),
			);
			return;
		}
	}
});

/*
	h
	--
	alias for htmlspecialchars()
*/
if (!function_exists("h")):
	function h($input)
	{
		return htmlspecialchars($input);
	}
endif;

if (!function_exists("civique_after_setup_theme")):
	function civique_after_setup_theme()
	{
		global $wp_version;

		// Add theme support for Automatic Feed Links
		add_theme_support("automatic-feed-links");

		// Add theme support for Post Formats
		$formats = ["gallery", "image", "aside", "link"];
		add_theme_support("post-formats", $formats);

		// Add theme support for Featured Images
		add_theme_support("post-thumbnails");

		// Add theme support for Custom Header
		$header_args = [
			"default-image" => get_template_directory_uri() . "/headers/1.jpg",
			"width" => 1280,
			"height" => 400,
			"flex-width" => false,
			"flex-height" => false,
			"random-default" => true,
			"header-text" => false,
			"default-text-color" => "",
			"uploads" => true,
			"wp-head-callback" => "",
			"admin-head-callback" => "",
			"admin-preview-callback" => "",
		];
		add_theme_support("custom-header", $header_args);

		$header_images = [
			"mist" => [
				"url" => get_template_directory_uri() . "/headers/1.jpg",
				"description" => "Mist",
			],
			"sea" => [
				"url" => get_template_directory_uri() . "/headers/2.jpg",
				"description" => "Sea",
			],
			"trees" => [
				"url" => get_template_directory_uri() . "/headers/3.jpg",
				"description" => "Trees",
			],
			"waterfall" => [
				"url" => get_template_directory_uri() . "/headers/4.jpg",
				"description" => "Waterfall",
			],
		];

		register_default_headers($header_images);

		// Add theme support for Semantic Markup
		$markup = [
			"search-form",
			"comment-form",
			"comment-list",
			"gallery",
			"caption",
		];
		add_theme_support("html5", $markup);
	}

	add_action("after_setup_theme", "civique_after_setup_theme");
endif;

if (!function_exists("civique_navigation_menus")):
	// Register Navigation Menus
	function civique_navigation_menus()
	{
		$locations = [
			"main-menu" => __("Main Menu", "civique"),
			"footer-menu" => __("Footer Menu", "civique"),
			"front-page-quick-menu" => __("Front Page Quick Menu", "civique"),
		];
		register_nav_menus($locations);
	}

	// Hook into the 'init' action
	add_action("init", "civique_navigation_menus");
endif;

if (!function_exists("civique_page_menu_items")):
	function civique_page_menu_items($args)
	{
		return wp_list_pages([
			"title_li" => "",
			"sort_column" => "menu_order, post_title",
			"depth" => $args["depth"],
			"echo" => $args["echo"],
		]);
	}
endif;

if (!function_exists("civique_enqueue_js_css")):
	function civique_enqueue_js_css()
	{
		// If WP_DEBUG is defined and true, use the non-minified versions
		if (defined("WP_DEBUG") && WP_DEBUG) {
			wp_enqueue_style(
				"civique",
				get_template_directory_uri() . "/civique.css",
				[],
				filemtime(get_template_directory() . "/civique.css"),
			);
			wp_enqueue_script(
				"civique",
				get_template_directory_uri() . "/civique.js",
				[],
				filemtime(get_template_directory() . "/civique.js"),
				true,
			);
		} else {
			wp_enqueue_style(
				"civique",
				get_template_directory_uri() . "/civique.min.css",
				[],
				filemtime(get_template_directory() . "/civique.min.css"),
			);
			wp_enqueue_script(
				"civique",
				get_template_directory_uri() . "/civique.min.js",
				[],
				filemtime(get_template_directory() . "/civique.min.js"),
				true,
			);
		}
		wp_enqueue_style("dashicons");
		if (is_singular()) {
			wp_enqueue_script("comment-reply");
		}
	}

	add_action("wp_enqueue_scripts", "civique_enqueue_js_css");
endif;

if (!function_exists("civique_custom_sidebar")):
	// Register Sidebar
	function civique_custom_sidebar()
	{
		$args = [
			"id" => "right-sidebar",
			"name" => __("Right Sidebar", "civique"),
			"description" => __(
				"Include widgets here to provide convenient supplementary information to your visitors.",
				"civique",
			),
			"before_widget" => __('<li id="%1$s" class="widget %2$s">'),
			"after_widget" => __("</li>\n"),
			"before_title" => __("<h3>"),
			"after_title" => __("</h3>"),
		];
		register_sidebar($args);
	}

	// Hook into the 'widgets_init' action
	add_action("widgets_init", "civique_custom_sidebar");
endif;

/*


	civique_admin_init()
	--
	registers custom settings
*/

if (!function_exists("civique_admin_init")):
	function civique_admin_init()
	{
		$settings = [
			"civique_facebook",
			"civique_twitter",
			"civique_address_1",
			"civique_address_2",
			"civique_city",
			"civique_state",
			"civique_zip_code",
			"civique_phone_number",
			"civique_custom_css",
			"civique_home_intro",
			"omega_ein",
		];

		foreach ($settings as $setting) {
			register_setting("civique-settings", $setting);
		}
	}

	add_action("admin_init", "civique_admin_init");
endif;

/*
	omega_non_profit_shortcode()
	--
	prints information about a non-profit
*/
function omega_non_profit_shortcode()
{
	$dt = "<dt>%s</dt><dd>%s</dd>";
	$td_right = '<td class="text-right">%s</td>';

	$url = sprintf(
		"https://projects.propublica.org/nonprofits/api/v1/organizations/%s.json",
		get_theme_mod("np_ein"),
	);

	$response = wp_remote_get($url);
	$json = json_decode($response["body"]);

	$rtn = "";

	$rtn = "<dl>";
	$rtn .= sprintf($dt, "Name", $json->organization->name);
	$rtn .= sprintf(
		$dt,
		"EIN",
		sprintf(
			"%s-%s",
			substr($json->organization->ein, 0, 2),
			substr($json->organization->ein, 2),
		),
	);
	$rtn .= sprintf(
		$dt,
		"Section",
		sprintf("501(c)(%s)", $json->organization->subsection_code),
	);
	$rtn .= sprintf(
		$dt,
		"Address",
		sprintf(
			"%s<br>%s, %s %s",
			$json->organization->address,
			$json->organization->city,
			$json->organization->state,
			$json->organization->zipcode,
		),
	);
	$rtn .= "</dl>";

	if (!empty($json->filings_with_data)) {
		$rtn .= sprintf(
			"<h3>%s</h3><p>%s</p>",
			"Filings with Data",
			"The following data are extracted from IRS Form 990 filings.  Click the year to see the entire filing.",
		);
		$rtn .= "<table>";
		$rtn .=
			"<thead> <tr> <th>Tax Year</th> <th>Revenue</th> <th>Expenses</th> <th>Ending Assets</th> <th>Ending Liabilities</th> </tr> </thead>";
		foreach ($json->filings_with_data as $filing) {
			$rtn .= "<tr>";
			$rtn .= sprintf(
				'<td><a href="%s">%s (pdf)</a></td>',
				$filing->pdf_url,
				$filing->tax_prd_yr,
			);
			$rtn .= sprintf($td_right, number_format($filing->totrevenue));
			$rtn .= sprintf($td_right, number_format($filing->totfuncexpns));
			$rtn .= sprintf($td_right, number_format($filing->totassetsend));
			$rtn .= sprintf($td_right, number_format($filing->totliabend));
			$rtn .= "</tr>";
		}
		$rtn .= "</table>";
	}

	if (!empty($json->filings_without_data)) {
		$rtn .= sprintf(
			"<h3>%s</h3><p>%s</p>",
			"Filings without Data",
			"The following filings have not had data extracted.  Click the year to see the entire filing.",
		);
		$rtn .= "<ul>";
		foreach ($json->filings_without_data as $filing) {
			$rtn .= sprintf(
				'<li><a href="%s">%s (pdf)</a></li>',
				$filing->pdf_url,
				$filing->tax_prd_yr,
			);
		}
		$rtn .= "</ul>";
	}

	$rtn .= sprintf(
		"<h4>Data Provided By</h4><p>%s</p>",
		make_clickable(nl2br($json->data_source)),
	);

	//return sprintf('<pre>%s</pre> %s', print_r($json, true), $rtn );

	return $rtn;
}
add_shortcode("civique_summary", "omega_non_profit_shortcode");

// Add Quicktags
function civique_np_shortcode()
{
	if (wp_script_is("quicktags")) { ?>
		<script type="text/javascript">
			QTags.addButton('civique_np_summary', 'IRS 990', '[civique_summary]', '', '', 'Insert non-profit IRS 990 statement summary.', 9);
		</script>
<?php }
}

// Hook into the 'admin_print_footer_scripts' action
add_action("admin_print_footer_scripts", "civique_np_shortcode");

/*
	omega_archive_pagination
	--
	displays pagination for the current archive
*/
if (!function_exists("omega_archive_pagination")):
	function omega_archive_pagination($pages = "", $range = 3)
	{
		$showitems = $range * 2 + 1;

		global $paged;
		if (empty($paged)) {
			$paged = 1;
		}

		if ($pages == "") {
			global $wp_query;
			$pages = $wp_query->max_num_pages;
			if (!$pages) {
				$pages = 1;
			}
		}

		if (1 != $pages) {
			echo '<div class="pagination">';

			echo sprintf(
				'<div class="row next-prev"><div class="col-md-6">%s</div><div class="col-md-6">%s</div></div>',
				$paged > 1
					? get_previous_posts_link("Previous Page")
					: "<em>This is the first page</em>",
				$paged < $pages
					? get_next_posts_link("Next Page")
					: "<em>This is the last page</em>",
			);
			echo sprintf(
				'<span class="meta">Page&nbsp;%u&nbsp;of&nbsp;%u</span> ',
				$paged,
				$pages,
			);

			if ($paged > 2 && $paged > $range + 1 && $showitems < $pages) {
				echo sprintf(
					'<span class="inactive"><a href="%1$s">%2$s</a></span> ',
					get_pagenum_link(1),
					"&laquo;&nbsp;First",
				);
			}

			if ($paged > 1 && $showitems < $pages) {
				echo sprintf(
					'<span class="inactive"><a href="%1$s">%2$s</a></span> ',
					get_pagenum_link($paged - 1),
					"&lsaquo;&nbsp;Previous",
				);
			}

			for ($i = 1; $i <= $pages; $i++) {
				if (
					1 != $pages &&
					(!($i >= $paged + $range + 1 || $i <= $paged - $range - 1) ||
						$pages <= $showitems)
				) {
					if ($paged == $i) {
						echo sprintf('<span class="%1$s">%2$u</span> ', "active", $i);
					} else {
						echo sprintf(
							'<span class="%1$s"><a href="%3$s">%2$u</a></span> ',
							"inactive",
							$i,
							get_pagenum_link($i),
						);
					}
				}
			}

			if ($paged < $pages && $showitems < $pages) {
				echo sprintf(
					'<span class="inactive"><a href="%1$s">%2$s</a></span> ',
					get_pagenum_link($paged + 1),
					"Next&nbsp;&rsaquo;",
				);
			}

			if (
				$paged < $pages - 1 &&
				$paged + $range - 1 < $pages &&
				$showitems < $pages
			) {
				echo sprintf(
					'<span class="inactive"><a href="%1$s">%2$s</a></span> ',
					get_pagenum_link($pages),
					"Last&nbsp;&raquo;",
				);
			}

			echo "</div>\n";
		}
	}
endif;
