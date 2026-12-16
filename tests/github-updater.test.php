<?php
// Run with: npm run test:updater   (or `php tests/github-updater.test.php`)

define("ABSPATH", __DIR__);
require __DIR__ . "/../src/lib/github-updater/class-civique-github-updater.php";

$failures = 0;
function check($label, $actual, $expected)
{
	global $failures;
	if ($actual !== $expected) {
		$failures++;
		echo "FAIL {$label}\n  expected: " .
			var_export($expected, true) .
			"\n  actual:   " .
			var_export($actual, true) .
			"\n";
	} else {
		echo "ok   {$label}\n";
	}
}

$U = "Civique_GitHub_Updater_V1";

function release($tag, $assets, $extra = [])
{
	return array_merge(
		[
			"tag_name" => $tag,
			"assets" => array_map(fn($n) => ["name" => $n], $assets),
		],
		$extra,
	);
}

// tags only belong to their own package
check("theme tag", $U::version_from_tag("civique-v1.2.0", "civique"), "1.2.0");
check(
	"plugin tag",
	$U::version_from_tag("civique-fundraiser-v1.0.0", "civique-fundraiser"),
	"1.0.0",
);
check(
	"theme ignores plugin tag",
	$U::version_from_tag("civique-fundraiser-v1.0.0", "civique"),
	"",
);
check(
	"plugin ignores theme tag",
	$U::version_from_tag("civique-v1.2.0", "civique-fundraiser"),
	"",
);
check(
	"prerelease tag",
	$U::version_from_tag("civique-v1.0.0-beta.13", "civique"),
	"1.0.0-beta.13",
);
check(
	"legacy tag",
	$U::version_from_tag("v1.0.0-beta.13", "civique", "v"),
	"1.0.0-beta.13",
);
check("legacy tag disabled", $U::version_from_tag("v1.0.0", "civique"), "");
check("garbage tag", $U::version_from_tag("civique-vnext", "civique"), "");

// asset names cannot overlap between packages
$both = release("civique-v2.0.0", ["civique-fundraiser-2.0.0.zip"]);
check(
	"theme does not pick plugin asset",
	$U::select_release([$both], "civique", false),
	null,
);

$releases = [
	release("civique-v1.0.0", ["civique-1.0.0.zip"]),
	release("civique-v1.10.0", ["civique-1.10.0.zip"]),
	release("civique-v1.9.0", ["civique-1.9.0.zip"]),
	release("civique-fundraiser-v3.0.0", ["civique-fundraiser-3.0.0.zip"]),
	release("civique-v2.0.0", ["civique-2.0.0.zip"], ["draft" => true]),
	release("civique-v2.1.0", ["civique-2.1.0.zip"], ["prerelease" => true]),
	release("civique-v2.2.0", []),
];

$best = $U::select_release($releases, "civique", false);
check("newest stable, numeric compare", $best["_version"] ?? null, "1.10.0");
check("selected asset", $best["_asset"]["name"] ?? null, "civique-1.10.0.zip");

$best = $U::select_release($releases, "civique", true);
check("prerelease channel", $best["_version"] ?? null, "2.1.0");

$best = $U::select_release($releases, "civique-fundraiser", false);
check("plugin picks own release", $best["_version"] ?? null, "3.0.0");

$best = $U::select_release(
	[
		release(
			"v1.0.0-beta.13",
			["civique-1.0.0-beta.13.zip"],
			["prerelease" => true],
		),
	],
	"civique",
	true,
	"v",
);
check(
	"legacy release still updatable",
	$best["_version"] ?? null,
	"1.0.0-beta.13",
);

check("beta < stable", version_compare("1.0.0-beta.13", "1.0.0", "<"), true);

exit($failures ? 1 : 0);
