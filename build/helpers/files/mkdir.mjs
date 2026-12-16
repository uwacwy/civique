import fs from "node:fs/promises";
import { fileURLToPath } from "node:url";
import { when } from "../Promises.mjs";
import { thenLog } from "../Thenable.mjs";
import { formatPath } from "../Paths.mjs";

/**
 *
 * @param {URL}     dirUrl URL to output directory
 * @param {boolean} clean  Delete existing output directory first.
 * @return {() => Promise<undefined | string>} function that creates the output directory when called
 */

export const mkdir = (dirUrl, clean) => () => {
	const ctx = {
		path: fileURLToPath(dirUrl),
		pretty: formatPath(fileURLToPath(dirUrl)),
	};
	return when(`Creating output directory: ${ctx.pretty}...`)
		.then(() =>
			clean
				? fs.rm(ctx.path, { recursive: true, force: true }).then(
						thenLog("clean", {
							project: () => `Cleaned output directory: ${ctx.pretty}`,
						})
					)
				: Promise.resolve()
		)
		.then(() => fs.mkdir(ctx.path, { recursive: true }));
};
