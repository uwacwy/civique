import Archiver from "archiver";
import cbfs from "fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { prettyCwdRelPath } from "../Paths.mjs";
import { when } from "../Promises.mjs";
import { thenLog } from "../Thenable.mjs";

/**
 * @typedef {Object} ZipFilesOpts
 * @property {URL} zipFileUrl zip destination
 * @property {URL} dirUrl     directory to zip
 */

/**
 * @param {ZipFilesOpts} opts
 * @return {() => Promise<string>} function that zips the directory when called
 */

export const zipFiles =
	({ zipFileUrl, dirUrl }, message = "Creating zip...") =>
	() => {
		const ctx = {
			pretty: {
				dir: prettyCwdRelPath(fileURLToPath(dirUrl)),
				zip: prettyCwdRelPath(fileURLToPath(zipFileUrl)),
			},
		};
		return when(
			message
				.replaceAll("{dir}", ctx.pretty.dir)
				.replaceAll("{zip}", ctx.pretty.zip)
		).then(() =>
			new Promise((resolve, reject) => {
				const zipFilePath = fileURLToPath(zipFileUrl);
				const output = cbfs.createWriteStream(zipFilePath);
				const archive = Archiver("zip", {
					zlib: { level: 9 },
				});

				output.on("close", () => {
					resolve(
						`${ctx.pretty.zip} (${archive.pointer().toLocaleString()} total bytes)`
					);
				});

				archive.on("error", (err) => {
					reject(err);
				});

				archive.pipe(output);

				const dirpath = fileURLToPath(dirUrl);
				const basename = path.basename(dirpath);
				archive.directory(dirpath, basename);

				return archive.finalize();
			}).then(
				thenLog("zip", {
					indentLevel: 1,
					project: () => ctx.pretty.zip,
				})
			)
		);
	};
