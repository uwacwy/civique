// @ts-check
//
// Builds release zips for the theme and plugin.
//
//   node esbuild.release.mjs                 build everything
//   node esbuild.release.mjs --package=theme build one package (theme|plugin)
//


import { base } from "./esbuild.base.mjs";

import { distDir, packages, zipUrl } from "./build/packages.mjs";

import { esbuildBundle, printEsbuildResult } from "./build/helpers/Esbuild.mjs";
import { copyFiles } from "./build/helpers/files/copy.mjs";
import { mkdir } from "./build/helpers/files/mkdir.mjs";
import { zipFiles } from "./build/helpers/files/zip.mjs";
import { syncUpdater } from "./build/helpers/sync-updater.mjs";
import { when } from "./build/helpers/Promises.mjs";
import { thenLog } from "./build/helpers/Thenable.mjs";
import { writeWordPressStylesheet } from "./build/helpers/WordPress.mjs";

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

	return variants
		.reduce(
			(chain, variant) =>
				chain
					.then(
						esbuildBundle({
							...base,
							entryPoints: p.entryPoints.map((e) => ({
								in: e.in,
								out: e.out + variant.suffix,
							})),
							outdir,
							metafile: true,
							sourcemap: variant.sourcemap,
							minify: variant.minify,
							treeShaking: variant.minify,
							assetNames: "assets/[hash]",
						})
					)
					.then(printEsbuildResult()),
			when(`Building ${p.kind} ${p.slug} ${p.version}...`).then(
				mkdir(dstDirUrl, !process.argv.includes("--no-clean"))
			)
		)
		.then(
			copyFiles({
				globOrGlobs: p.copyGlobs,
				srcDirUrl: p.srcDir,
				dstDirUrl,
			})
		)
		.then(
			copyFiles({
				globOrGlobs: ["./LICENSE", ...(isTheme ? ["./README.md"] : [])],
				srcDirUrl: rootUrl,
				dstDirUrl,
			})
		)
		.then(() =>
			isTheme
				? writeWordPressStylesheet(new URL("./style.css", dstDirUrl))()
				: undefined
		)
		.then(zipFiles(zipUrl(p), dstDirUrl))
		.then((artifact) =>
			when(`Built '${p.slug}'.`, { artifact }).then(
				thenLog("artifact", {
					project: (a) => a.artifact,
				})
			)
		);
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
