import fs from "node:fs/promises";
import { fileURLToPath } from "node:url";
import { when } from "../Promises.mjs";
import { thenLog } from "../Thenable.mjs";
import { formatPath } from "../Paths.mjs";

/**
 * @typedef {Object} MkdirOpts
 * @property {URL}     url   dir to create
 * @property {boolean} clean whether to remove first
 */

/**
 *
 * @param {MkdirOpts} opts
 * @param {boolean}   opts.clean whether to clean first
 * @return {() => Promise<undefined | string>} function that creates the output directory when called
 */

export const mkdir =
	({ url: dirUrl, clean }, message = "Creating output directory: {dir}...") =>
	() => {
		const ctx = {
			path: fileURLToPath(dirUrl),
			pretty: formatPath(fileURLToPath(dirUrl)),
		};
		return when(message.replaceAll("{dir}", ctx.pretty))
			.then(() =>
				clean
					? fs.rm(ctx.path, { recursive: true, force: true }).then(
							thenLog("clean", {
								indentLevel: 1,
								project: () =>
									`Cleaned output directory: ${ctx.pretty}`,
							})
						)
					: Promise.resolve()
			)
			.then(() => fs.mkdir(ctx.path, { recursive: true }));
	};
