// @ts-check
import fs from "node:fs/promises";
import { fileURLToPath } from "node:url";
import pkg from "../../package.json" with { type: "json" };
import { when } from "./Promises.mjs";
import { thenLog } from "./Thenable.mjs";
import { formatPath } from "./Paths.mjs";

/**
 *
 * @param {Object<string, string>} record key-value pairs to convert to stylesheet comment
 * @return {string} WordPress stylesheet comment block
 */
export const buildWordPressHeader = (record) => {
	const longestKey = Math.max(...Object.keys(record).map((k) => k.length));
	return [
		"/**",
		...Object.keys(record).map((k) =>
			" * ".concat(`${k}:`.padEnd(longestKey + 1), ` ${record[k]}`)
		),
		" */",
	].join("\n");
};

/**
 *
 * @param {URL} manifestUrl URL to write the stylesheet comment to
 * @return {() => Promise<void>} function that writes the stylesheet when called
 */
export const writeWordPressStylesheet = (manifestUrl) => () => {
	const pretty = formatPath(fileURLToPath(manifestUrl));
	return when(`Writing WordPress theme/plugin header to ${pretty}...`).then(
		() =>
			fs
				.writeFile(
					manifestUrl,
					buildWordPressHeader({
						"Theme Name": pkg.name,
						"Theme URI": pkg.repository,
						"Author": pkg.author,
						"Author URI": "https://unitedwayalbanycounty.org",
						"Version": pkg.version,
						"License": pkg.license || "MIT",
						"Requires at least": "6.0",
						"Requires PHP": "7.4",
						"Update URI": pkg.repository,
						"Description": pkg.description,
						"Text Domain": "civique",
					})
				)
				.then(
					thenLog("write-file", {
						project: () => pretty,
					})
				)
	);
};
