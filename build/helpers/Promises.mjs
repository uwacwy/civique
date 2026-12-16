// @ts-check

import chalk from "chalk";

/**
 * @overload
 * @param {string} message string to log
 * @return {Promise<void>} promise that resolves after logging message
 */

/**
 * @template T
 * @overload
 * @param {string} message string to log
 * @param {T}      ctx     context object to pass through
 * @return {Promise<T>} promise that resolves to ctx after logging message
 */

/**
 * @typedef {Object} WhenFn
 * @template T
 * @property {function(string, T):  Promise<T>} fn
 */

/**
 * @template {Record<string, unknown> } T
 * @param {string} message string to log
 * @param {T}      [ctx]   context object to pass through
 * @return {Promise<void | T>} promise that resolves to ctx after logging message
 */
export const whenImpl = (message, ctx) =>
	Promise.resolve(chalk.bold.whiteBright(message))
		.then(console.log)
		.then(() => ctx);

/**
 * @typedef {Object} WhenBackpack
 * @property {function(string, any): function(): Promise<any>} fn
 */

/**
 * Returns a function that logs and passes context through
 */
export const when = Object.assign(whenImpl, {
	/**
	 * @template T
	 * @param {string} msg
	 * @return {(ctx?: T) => Promise<T|undefined>}
	 */
	fn: (msg) => (ctx) => whenImpl(msg, ctx),
});

/**
 * @template T
 * @param {Array<Promise<T>>} promises
 * @return {Promise<T[]>} promise that resolves when all promises have resolved in series
 */
export const serial = async (promises) => {
	/** @type {T[]} */
	const results = [];

	for await (const promise of promises) {
		const result = await promise;
		results.push(result);
	}

	return results;
};

/**
 *
 * @template I
 * @template O
 * @param {(i: I) => Promise<O>} fn
 * @return {(items: I[]) =>Promise<O[]>} function that maps items to a Promise<O[]>
 */
export const map = (fn) => (arr) => Promise.all(arr.map(fn));

/**
 * @template I input item type
 * @template  O mapped output type
 * @param {(i: I) => Promise<O>} fn
 * @return {(items: I[]) => Promise<O[]>} function
 */
export const mapSerial = (fn) => async (arr) => {
	const results = [];
	for (const i of arr) {
		results.push(await fn(i));
	}
	return results;
};
