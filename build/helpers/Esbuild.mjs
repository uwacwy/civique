import fs from "node:fs/promises";

import esbuild from "esbuild";
import { setCause } from "./Errors.mjs";
import { mapLog } from "./Mapable.mjs";
import { formatPath } from "./Paths.mjs";
import { mapSerial, when } from "./Promises.mjs";
import { thenLog } from "./Thenable.mjs";
import { base } from "../../esbuild.base.mjs";

/**
 * @typedef {import("esbuild")} esbuild
 */

/**
 * Write esbuild build result to console.
 * @template {esbuild.BuildResult} T
 * @param {string} tag tag for logs
 * @return { (r: T) => T} same result, untouched
 */
export const printEsbuildResult =
	(tag = "esbuild") =>
	(result) => {
		// console.log(result);
		Object.entries(result.metafile.outputs).map(
			mapLog(tag, {
				indentLevel: 1,
				project: ([outfile, info]) =>
					`${formatPath(outfile)} (${info.bytes.toLocaleString()} bytes)`,
			})
		);

		return result;
	};

/**
 *
 * @template {Partial<esbuild.BuildOptions>} T
 * @param {esbuild.SameShape<esbuild.BuildOptions, T>} buildOptions
 * @return {() => Promise<esbuild.BuildResult<T>>} function that builds when called
 */
export const esbuildBundle = (buildOptions) => () =>
	when("Building with esbuild...").then(() =>
		esbuild.build({
			...buildOptions,
		})
	);

export const esbuildMinify = (loader, src, dst) => () =>
	when(`Minifying ${formatPath(src)} to ${formatPath(dst)}...`).then(() =>
		esbuild
			.transform(src, {
				minify: true,
				loader,
			})
			.then(thenLog("minify"))
			.then((result) => fs.writeFile(dst, result.code))
			.catch(setCause(`Failed to minify ${src} to ${dst}`))
	);

/**
 * @typedef {Object} Variant
 * @property {string}  suffix    file suffix for this variant
 * @property {boolean} sourcemap whether to generate a sourcemap
 * @property {boolean} minify    whether to minify the output
 */

/**
 *
 * @param {{variants: Variant[], outdir: string, packageConfig: import("./build/packages.mjs").PackageConfig}} opts    bundling options
 * @param {string}                                                                                             message log message for this build variant
 */
export const bundleWithEsbuild =
	({ variants, outdir, packageConfig }, message = "Creating bundle...") =>
	() =>
		when(message, variants).then(
			mapSerial((variant) =>
				esbuild
					.build({
						...base,
						entryPoints: packageConfig.entryPoints.map((e) => ({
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
					.then(printEsbuildResult(variant.minify ? `min` : `dev`))
			)
		);
