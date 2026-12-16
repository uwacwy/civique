// @ts-check
//
// Builds release zips for the theme and plugin.
//
//   node esbuild.release.mjs                 build everything
//   node esbuild.release.mjs --package=theme build one package (theme|plugin)
//

import pkg from "./package.json" with { type: "json" };

import { distDir, packages, zipUrl } from "./build/packages.mjs";

import { copyFiles } from "./build/helpers/files/copy.mjs";
import { mkdir } from "./build/helpers/files/mkdir.mjs";
import { zipFiles } from "./build/helpers/files/zip.mjs";
import { syncUpdater } from "./build/helpers/sync-updater.mjs";
import { when } from "./build/helpers/Promises.mjs";
import { thenLog } from "./build/helpers/Thenable.mjs";
import { buildWordPressHeader } from "./build/helpers/WordPress.mjs";
import { replaceInFile } from "./build/helpers/Strings.mjs";
import { bundleWithEsbuild } from "./build/helpers/Esbuild.mjs";

const rootUrl = new URL("./", import.meta.url);
/**
 * @param {import("./build/packages.mjs").PackageConfig} p package to build
 * @return {Promise<unknown>} resolves when the zip has been written
 */
const buildPackage = (p) => {
	const dstDirUrl = distDir(p);
	const outdir = `dist/${p.kind}s/${p.slug}`;
	const isTheme = p.kind === "theme";

	// the theme ships an unminified build for WP_DEBUG; the plugin ships one minified file
	const variants = isTheme
		? [
				{ suffix: "", sourcemap: true, minify: false },
				{ suffix: ".min", sourcemap: false, minify: true },
			]
		: [{ suffix: "", sourcemap: false, minify: true }];

	/** @type {Record<'theme'|'plugin', string>} */
	const stubHeaders = {
		theme: buildWordPressHeader({
			"Theme Name": "Civique",
		}),
		plugin: buildWordPressHeader({
			"Plugin Name": "Civique Fundraiser",
		}),
	};

	const commonHeader = {
		"Author": pkg.author,
		"Author URI": "https://unitedwayalbanycounty.org",
		"Version": pkg.version,
		"License": pkg.license || "MIT",
		"Requires at least": "6.0",
		"Requires PHP": "7.4",
		"Update URI": pkg.repository,
		"Description": pkg.description,
	};

	return when(`Packaging ${p.kind} ${p.slug} ${p.version}...`)
		.then(
			mkdir(
				{
					url: dstDirUrl,
					clean: !process.argv.includes("--no-clean"),
				},
				`Creating ${p.kind} output directory...`
			)
		)
		.then(
			bundleWithEsbuild(
				{ variants, outdir, packageConfig: p },
				`Bundling ${p.kind} assets...`
			)
		)
		.then(
			copyFiles(
				{
					globOrGlobs: p.copyGlobs,
					srcDirUrl: p.srcDir,
					dstDirUrl,
				},
				`Copying ${p.kind} files...`
			)
		)
		.then(
			copyFiles(
				{
					globOrGlobs: ["./LICENSE", ...(isTheme ? ["./README.md"] : [])],
					srcDirUrl: rootUrl,
					dstDirUrl,
				},
				`Copying LICENSE and README files...`
			)
		)
		.then(
			replaceInFile(
				{
					message: `Writing ${p.kind} header to {path}`,
					fileUrl: new URL(
						isTheme ? "./style.css" : "./civique-fundraiser.php",
						dstDirUrl
					),
				},
				{
					find: stubHeaders.theme,
					replace: buildWordPressHeader({
						"Theme Name": "Civique",
						"Theme URI": pkg.repository,
						"Text Domain": "civique",
						...commonHeader,
					}),
				},
				{
					find: stubHeaders.plugin,
					replace: buildWordPressHeader({
						"Plugin Name": "Civique Fundraiser",
						"Plugin URI": pkg.repository,
						"Text Domain": "civique-fundraiser",
						...commonHeader,
						"Description":
							"Civique Fundraiser provide widgets to help you show non-profit campaign progress.",
					}),
				}
			)
		)
		.then(
			zipFiles(
				{ zipFileUrl: zipUrl(p), dirUrl: dstDirUrl },
				`Zipping {dir} to {zip}...`
			)
		)
		.then((artifact) =>
			when(`Built '${p.slug}' ${p.kind}.`, { artifact }).then(
				thenLog("artifact", {
					indentLevel: 1,
					project: (a) => a.artifact,
				})
			)
		)
		.then(() => console.log());
};

const selected = process.argv
	.find((a) => a.startsWith("--package="))
	?.split("=")[1];

const toBuild = selected ? [packages[selected]] : Object.values(packages);

if (toBuild.some((p) => !p)) {
	console.error(`Unknown package "${selected}". Use theme or plugin.`);
	process.exit(1);
}

syncUpdater();

toBuild
	.reduce(
		(chain, p) => chain.then(() => buildPackage(p)),
		/** @type {Promise<unknown>} */ (Promise.resolve())
	)
	.catch((error) => {
		console.error("Build failed due to a build error...", error);
		return process.exit(1);
	});
