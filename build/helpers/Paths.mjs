// @ts-check
import chalk from "chalk";
import cbfs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

/**
 * Normalize/resolve a file path to an absolute POSIX-style path.
 *
 * @param {string} filePath
 * @return {string} Absolute POSIX-style file path
 */
export const resolveAbsPosix = (filePath) =>
	(path.isAbsolute(filePath) ? filePath : path.resolve(filePath))
		.split(path.sep)
		.join(path.posix.sep);

/**
 * Ensure a path has a trailing slash.
 *
 * @param {string} s path that needs a trailing slash
 * @return {string} a path that has a trailing slash.
 */
export const trailingSlashIt = (s) => (s.endsWith("/") ? s : s + "/");

/**
 * Formats a file basename for display.
 *
 * @param {string} basename The file basename to format.
 * @return {string} The formatted file basename.
 */
export const formatBasename = (basename) => {
	// dotfiles => bold.white
	if (basename.startsWith(".")) {
		return chalk.bold.white(basename);
	}

	return basename
		.split(".")
		.map((seg, idx, all) => {
			if (seg === "**") {
				return chalk.bold.magenta(seg);
			}

			if (seg === "*") {
				return chalk.magenta(seg);
			}
			if (idx === 0) {
				return chalk.cyan(seg);
			}

			// last
			if (idx === all.length - 1) {
				return chalk.dim.white(seg);
			}

			return chalk.dim.cyan(seg);
		})
		.join(chalk.dim.white("."));
};

/**
 * @typedef {Object} FormatPathOpts
 * @property {string} cwd current working directory
 * @property {string} sep path separator to use for output (default is path.posix.sep)
 */

/**
 * Formats a file path for display.
 *
 * @param {string}                  filePath The file path to format.3
 * @param {Partial<FormatPathOpts>} [opts]   The current working directory to make the path relative to.
 * @return {string} The formatted file path.
 */
export const formatPath = (filePath, opts) => {
	const { cwd, sep } = {
		cwd: process.cwd(),
		sep: path.posix.sep,
		...opts,
	};
	const cwdAbs = resolveAbsPosix(cwd);
	const filePathAbs = resolveAbsPosix(filePath);

	const exists = cbfs.existsSync(filePathAbs);
	const inCwd = filePathAbs.startsWith(cwdAbs);
	let isDirectory = false;
	let isFile = false;
	let isExecutable = false;

	if (exists) {
		const stats = cbfs.statSync(filePathAbs);
		isDirectory = stats.isDirectory();
		isFile = stats.isFile();
		// eslint-disable-next-line no-bitwise
		isExecutable = isFile && (stats.mode & 0o111) !== 0;
	}

	const segments = filePathAbs
		.slice(inCwd ? cwdAbs.length : 0)
		.split(path.posix.sep)
		.filter(Boolean);

	if (segments.length === 1) {
		return formatBasename(segments[0]);
	}

	/** @type {string[]} */
	const chunks = [];

	// cwdAbs begins with /, so the array is ['', ...dirnames, basename]
	if (inCwd) {
		chunks.push(chalk.dim.white("."));
	}

	// console.log({ inCwd, segments });

	chunks.push(
		...segments.map((seg, idx, all) => {
			if (seg === "**") {
				return chalk.bold.magenta(seg);
			}

			if (seg === "*") {
				return chalk.magenta(seg);
			}

			// if not first or last segment, color as dim white
			if (idx < all.length - 1) {
				return chalk.white(seg);
			}

			// if last, use basename formatting
			if (idx === all.length - 1) {
				if (isDirectory) {
					return chalk.green(seg) + chalk.white(path.posix.sep);
				}
				const fmted = formatBasename(seg);
				return isExecutable ? chalk.bold.green(fmted) : fmted;
			}

			return seg;
		})
	);

	// console.log({ segments, chunks });

	return chunks.join(chalk.bold.dim(sep));
};

/**
 * Print a path relative to cwd, formatted.
 * @param {string} filePath a path
 * @return {string} the path, shown relative to cwd and formatted
 */
export const prettyCwdRelPath = (filePath) => {
	const cwd = process.cwd();
	const rel = path.relative(cwd, filePath);
	return formatPath(rel, { cwd });
};

/**
 * @deprecated use pretty instead
 * @param {string}         subject string to make pretty
 * @param {string[]}       paths   paths to prettify
 * @param {FormatPathOpts} [opts]  current working directory
 * @return {string} subject, prettified
 */
export const prettyPaths = (subject, paths, opts) =>
	paths.reduce(
		(result, p) => result.replaceAll(p, formatPath(p, opts)),
		subject
	);

/**
 *
 * @param {string}         subject     String with paths that need prettifying.
 * @param {(string|URL)[]} pathsOrUrls array of strings and URLs that should be considered for formatting
 * @param {FormatPathOpts} [opts]      path for relative path calculation
 * @return {string} prettified string
 */
export const pretty = (subject, pathsOrUrls, opts) => {
	return pathsOrUrls
		.map((pathOrUrl) =>
			pathOrUrl instanceof URL ? fileURLToPath(pathOrUrl) : pathOrUrl
		)
		.map((p) => path.resolve(p))
		.reduce(
			(result, p) => result.replaceAll(p, formatPath(p, opts)),
			subject
		);
};
