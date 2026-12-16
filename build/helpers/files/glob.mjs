import fs from "node:fs/promises";

/**
 *
 * @param {string|string[]}         pattern Glob pattern
 * @param {fs.promises.GlobOptions} opts    Options for glob
 * @return {Promise<string[]>} Promise of matched file paths
 */

export const glob = async (pattern, opts) => {
	const result = [];
	for await (const file of fs.glob(pattern, opts)) {
		result.push(file);
	}
	return result;
};
