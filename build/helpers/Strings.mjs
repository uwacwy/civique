/**
 * @typedef {Object} Serializable
 * @property {function(): string} toString Method that returns a string representation.
 */

import fs from "node:fs/promises";
import { when } from "./Promises.mjs";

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
 * @param {FindReplace[]} replacements
 * @return {(subject: string) => string} 	string with replacements applied
 */
export const replaceStrings = (replacements) => (subject) =>
	replacements.reduce(
		(str, { find, replace }) => str.replace(find, replace),
		subject
	);

/**
 * Replace strings in a file
 * @param {URL}           fileUrl      url to file
 * @param {FindReplace[]} replacements
 * @return {() => Promise<void>} function to run replacements
 */
export const replaceInFile =
	(fileUrl, ...replacements) =>
	() =>
		when(`Replacing strings in ${fileUrl}`).then(() =>
			fs
				.readFile(fileUrl, "utf8")
				.then(replaceStrings(replacements))
				.then((content) => fs.writeFile(fileUrl, content))
		);
