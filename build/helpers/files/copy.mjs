import fs from "node:fs/promises";
import path from "node:path";
import { fileURLToPath, pathToFileURL } from "node:url";
import { formatPath, formatBasename } from "../Paths.mjs";
import { when } from "../Promises.mjs";
import { thenLog } from "../Thenable.mjs";
import { Curries } from "../Urls.mjs";
import { Arrow, replaceStrings } from "../Strings.mjs";
import { glob } from "./glob.mjs";

/**
 * @typedef {Object} CopyFilesConfig
 * @property {string|string[]} globOrGlobs Glob pattern of files to copy from src to dst
 * @property {URL}             srcDirUrl   Source directory URL
 * @property {URL}             dstDirUrl   Destination directory URL
 */

/**
 * Copy files from src to dst.
 * @param {CopyFilesConfig} config
 * @param {string}          message log message
 * @return {() => Promise<void>} function that copies files when called
 */

export const copyFiles =
	({ globOrGlobs, srcDirUrl, dstDirUrl }, message = "Copying files...") =>
	() =>
		when(message, {
			globs: Array.isArray(globOrGlobs) ? globOrGlobs : [globOrGlobs],
			urls: {
				src: srcDirUrl,
				dst: dstDirUrl,
				cwd: pathToFileURL(process.cwd()),
			},
		})
			.then((ctx) => {
				const relativeToCwd = Curries.relativeToUrl(ctx.urls.cwd);
				return {
					...ctx,
					relativeToCwd,
					absolutePaths: {
						src: fileURLToPath(ctx.urls.src),
						dst: fileURLToPath(ctx.urls.dst),
						cwd: fileURLToPath(ctx.urls.cwd),
					},
					relativePaths: {
						src: relativeToCwd(ctx.urls.src),
						dst: relativeToCwd(ctx.urls.dst),
					},
				};
			})
			.then((ctx) =>
				glob(ctx.globs, { cwd: ctx.absolutePaths.src }).then((files) => ({
					...ctx,
					files,
					longestBasename: Math.max(
						...files.map((f) => path.basename(f).length)
					),
					groupedByDirectory: Object.groupBy(files, (f) =>
						path.dirname(f)
					),
				}))
			)
			.then(async (ctx) => {
				let mkdirSuccesses = 0;
				const madeDir = ({ dstPath, cwd }) =>
					thenLog("mkdir", {
						idx: mkdirSuccesses++,
						length: Object.keys(ctx.groupedByDirectory).length,
						indentLevel: 1,
						project: () => formatPath(dstPath, { cwd }),
					});

				for (const [dirRel, files] of Object.entries(
					ctx.groupedByDirectory
				)) {
					let cpSuccesses = 0;
					const copiedFile = ({ src, dst }) => {
						const dstBase = path.basename(dst);
						return thenLog("copy-file", {
							idx: cpSuccesses++,
							length: files.length,
							indentLevel: 2,
							project: () =>
								replaceStrings(
									`${dstBase.padEnd(ctx.longestBasename)}  ${Arrow.Left}  ${src}`,
									{ find: dstBase, replace: formatBasename(dstBase) },
									{
										find: src,
										replace: formatPath(src, {
											cwd: ctx.absolutePaths.cwd,
										}),
									}
								),
						});
					};

					await fs
						.mkdir(path.join(ctx.absolutePaths.dst, dirRel), {
							recursive: true,
						})
						.then(
							madeDir({
								dstPath: path.join(ctx.absolutePaths.dst, dirRel),
								cwd: ctx.absolutePaths.cwd,
							})
						)
						.then(async () => {
							for await (const f of files) {
								const src = path.join(ctx.absolutePaths.src, f);
								const dst = path.join(ctx.absolutePaths.dst, f);
								await fs
									.copyFile(src, dst)
									.then(copiedFile({ src, dst }));
							}
						});
				}
			})
			.then(() => Promise.resolve());
