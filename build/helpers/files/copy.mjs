import cbfs from "fs";
import fs from "node:fs/promises";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { mapLog } from "../Mapable.mjs";
import { formatPath, prettyPaths, trailingSlashIt } from "../Paths.mjs";
import { serial, when } from "../Promises.mjs";
import { thenLog } from "../Thenable.mjs";
import { Curries } from "../Urls.mjs";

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
				cwd: new URL(trailingSlashIt(process.cwd()), "file://"),
			},
		})
			.then((ctx) => ({
				...ctx,
				relativeToCwd: Curries.relativeToUrl(ctx.urls.cwd),
			}))
			.then((ctx) => ({
				...ctx,
				absolutePaths: {
					src: fileURLToPath(ctx.urls.src),
					dst: fileURLToPath(ctx.urls.dst),
					cwd: fileURLToPath(ctx.urls.cwd),
				},
				relativePaths: {
					src: ctx.relativeToCwd(ctx.urls.src),
					dst: ctx.relativeToCwd(ctx.urls.dst),
				},
			}))
			.then(
				thenLog("copy-files", {
					project: ({ absolutePaths: { src, dst, cwd } }) =>
						prettyPaths(`${src} → ${dst}`, [src, dst], cwd),
				})
			)
			.then((ctx) =>
				new Promise((resolve, reject) =>
					cbfs.glob(
						globOrGlobs,
						{ cwd: ctx.absolutePaths.src },
						(err, files) => (err ? reject(err) : resolve(files))
					)
				).then((/**@type {string[]} */ files) => ({
					...ctx,
					files,
				}))
			)
			.then((ctx) => ({
				...ctx,
				directories: [
					...ctx.files.reduce(
						(
							/** @type {Set<string>} */ dirSet,
							/** @type {string} */ filePath
						) => dirSet.add(path.dirname(filePath)),
						new Set()
					),
				],

				groupedByDirectory: Object.groupBy(ctx.files, (f) =>
					path.dirname(f)
				),
			}))
			.then((ctx) =>
				Promise.resolve(
					ctx.directories.map((dir) =>
						fs.mkdir(path.join(ctx.absolutePaths.dst, dir), {
							recursive: true,
						})
					)
				)
					.then((p) => Promise.all(p))
					.then((dirs) => ({
						...ctx,
						directories: dirs
							.filter((d) => d !== undefined)
							.map(
								mapLog("mkdir", {
									project: (d) => formatPath(d, ctx.absolutePaths.cwd),
								})
							),
					}))
			)
			.then((ctx) =>
				new Promise((resolve) => {
					// figure out column width for logging
					// calculate with unformatted paths
					// then, use .replace(path, formattedPath) to log
					// without messing up alignment
					const joined = ctx.files.map((f) => ({
						src: path.posix.join(ctx.absolutePaths.src, f),
						dst: path.posix.join(ctx.absolutePaths.dst, f),
					}));
					const columnWidth = Math.max(
						...joined.map(({ src }) => src.length)
					);

					return resolve(
						ctx.files
							.map((file) => ({
								srcFilePath: path.join(ctx.absolutePaths.src, file),
								dstFilePath: path.join(ctx.absolutePaths.dst, file),
							}))
							.map(({ srcFilePath, dstFilePath }, idx, all) =>
								fs.copyFile(srcFilePath, dstFilePath).then(
									thenLog("copy-files", {
										idx,
										length: all.length,
										project: () =>
											prettyPaths(
												`${srcFilePath.padEnd(columnWidth, " ")} → ${dstFilePath}`,
												[srcFilePath, dstFilePath],
												ctx.absolutePaths.cwd
											),
									})
								)
							)
					);
				}).then((promises) => serial(promises).then(() => ctx))
			)
			.then(() => Promise.resolve());
