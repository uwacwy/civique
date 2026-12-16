<?php
/**
 * Plugin Name: Civique Fundraiser
 */

if (!defined("ABSPATH")) {
	exit();
}

define("CIVIQUE_FUNDRAISER_FILE", __FILE__);
define("CIVIQUE_FUNDRAISER_DIR", plugin_dir_path(__FILE__));

// the updater must be registered on every request (not only in wp-admin)
// so that WP-Cron update checks can see it
require_once CIVIQUE_FUNDRAISER_DIR . "lib/class-civique-github-updater.php";
new Civique_GitHub_Updater_V1([
	"type" => "plugin",
	"slug" => "civique-fundraiser",
	"basename" => plugin_basename(__FILE__),
	"repository" => "uwacwy/civique",
]);

add_action("widgets_init", function () {
	require_once CIVIQUE_FUNDRAISER_DIR . "includes/class-fundraiser-widget.php";
	require_once CIVIQUE_FUNDRAISER_DIR .
		"includes/class-bloomerang-campaign-widget.php";

	register_widget(Civique_Fundraiser_Widget::class);
	register_widget(Civique_Bloomerang_Campaign_Widget::class);
});

// only load the stylesheet on pages where a fundraiser widget is displayed
add_action("wp_enqueue_scripts", function () {
	$widgets = ["civique_fundraiser", "civique_bloomerang_campaign"];
	foreach ($widgets as $id_base) {
		if (is_active_widget(false, false, $id_base, true)) {
			$data = get_file_data(CIVIQUE_FUNDRAISER_FILE, [
				"Version" => "Version",
			]);
			wp_enqueue_style(
				"civique-fundraiser",
				plugins_url("fundraiser.css", CIVIQUE_FUNDRAISER_FILE),
				[],
				$data["Version"],
			);
			return;
		}
	}
});
