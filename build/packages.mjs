// @ts-check
import fs from "node:fs";
import pkg from "../package.json" with { type: "json" };

const root = new URL("../", import.meta.url);

/**
 * Reads the "Version:" header from a WordPress plugin file.
 * @param {URL} file plugin main file
 * @return {string} version string
 */
const readHeaderVersion = (file) => {
	const match = fs
		.readFileSync(file, "utf8")
		.match(/^[ \t/*#@]*Version:[ \t]*(\S+)/im);
	if (!match) {
		throw new Error(`No Version header found in ${file.pathname}`);
	}
	return match[1];
};

/**
 * @typedef {Object} PackageConfig
 * @property {"theme"|"plugin"}                 kind        WordPress package type
 * @property {string}                           slug        directory name, asset prefix and tag prefix
 * @property {URL}                              srcDir      package source directory
 * @property {string}                           version     version to release
 * @property {Array<{in: string, out: string}>} entryPoints esbuild entry points; `out` is relative to the package directory
 * @property {string[]}                         copyGlobs   files copied (relative to srcDir) into the package
 */

/** @type {Record<string, PackageConfig>} */
export const packages = {
	theme: {
		kind: "theme",
		slug: "civique",
		srcDir: new URL("./src/themes/civique/", root),
		version: pkg.version,
		entryPoints: [
			{ in: "src/themes/civique/css/civique.scss", out: "civique" },
			{ in: "src/themes/civique/ts/civique.ts", out: "civique" },
		],
		copyGlobs: ["**/*.php", "css/img/brand_logo.png"],
	},
	plugin: {
		kind: "plugin",
		slug: "civique-fundraiser",
		srcDir: new URL("./src/plugins/civique-fundraiser/", root),
		version: readHeaderVersion(
			new URL(
				"./src/plugins/civique-fundraiser/civique-fundraiser.php",
				root
			)
		),
		entryPoints: [
			{
				in: "src/plugins/civique-fundraiser/assets/fundraiser.scss",
				out: "fundraiser",
			},
		],
		copyGlobs: ["**/*.php"],
	},
};

/**
 * Directory the package is staged in before being zipped.
 * @param {PackageConfig} p package
 * @return {URL} staging directory
 */
export const distDir = (p) => new URL(`./dist/${p.kind}s/${p.slug}/`, root);

/**
 * @param {PackageConfig} p package
 * @return {URL} zip file location
 */
export const zipUrl = (p) => new URL(`./dist/${p.slug}-${p.version}.zip`, root);

/**
 * Directories that receive a copy of the shared GitHub updater.
 */
export const updaterSource = new URL(
	"./src/lib/github-updater/class-civique-github-updater.php",
	root
);

export const updaterTargets = Object.values(packages).map(
	(p) => new URL("./lib/class-civique-github-updater.php", p.srcDir)
);
