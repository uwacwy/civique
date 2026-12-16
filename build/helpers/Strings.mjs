/**
 * @typedef {Object} Serializable
 * @property {function(): string} toString Method that returns a string representation.
 */

import fs from "node:fs/promises";
import { when } from "./Promises.mjs";
import { pretty } from "./Paths.mjs";

/**
 * @typedef {Object} FindReplace
 * @property {string|RegExp} find    string or regexp to find
 * @property {string}        replace string to replace with
 */

/**
 * csharp-style string value replacement
 *
 * @param {string}                   templateString string including {0}, {1}, etc. placeholders
 * @param {Array<Serializable|null>} args           values to replace placeholders
 * @return {string} formatted string with tokens replaced (if possible)
 */
export const format = (templateString, ...args) =>
	templateString.replace(
		/\{(\d+)\}/g,
		(match, index) => args[index]?.toString() ?? match
	);

/**
 * Apply multiple replacements to a string.
 * @param {string}        subject      string to apply replacements to
 * @param {FindReplace[]} replacements array of {find,replace} to apply
 * @return {(subject: string) => string} 	string with replacements applied
 */
export const replaceStrings = (subject, ...replacements) =>
	replacements.reduce(
		(str, { find, replace }) => str.replace(find, replace),
		subject
	);

/**
 * Replace strings in a file
 * @param {{message?: string, fileUrl: URL}} opts         file info
 * @param {FindReplace[]}                    replacements
 * @return {() => Promise<void>} function to run replacements
 */
export const replaceInFile =
	(opts, ...replacements) =>
	() => {
		const { fileUrl: filePath, message } = {
			message: "Replacing strings in {path}...",
			...opts,
		};
		return when(
			pretty(message.split("{path}").join(filePath.pathname), [
				filePath.pathname,
			])
		).then(() =>
			fs
				.readFile(filePath, "utf8")
				.then((c) => replaceStrings(c, ...replacements))
				.then((content) => fs.writeFile(filePath, content))
		);
	}; // type GlobPromise = <Args extends unknown[] = Parameters<typeof fs.glob>>(...globArgs) => Promise<string[]>;
// unicode arrows for pretty output
export const Arrow = {
	Left: "\u2190",
	Right: "\u2192",
	Up: "\u2191",
	Down: "\u2193",
};
