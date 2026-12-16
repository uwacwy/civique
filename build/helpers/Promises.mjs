// @ts-check

import chalk from "chalk";

/**
 * @typedef {Object} WhenBackpackNoContext
 * @property { (msg: string) => () => Promise<void>} fn wrapped `when` callback
 */

/**
 * @template T
 * @typedef {Object} WhenBackpackWithContext
 * @property { (msg: string, ctx: T) => () => Promise<T>} fn wrapped `when` callback
 */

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
 * @param {string}  message
 * @param {unknown} [ctx]
 */
export function whenImpl(message, ctx) {
	return Promise.resolve(chalk.bold.whiteBright(message))
		.then(console.log, console.error)
		.then(() => ctx);
}

/**
 * @template T
 * @typedef {WhenBackpackNoContext|WhenBackpackWithContext<T>} WhenBackpack
 */

/**
 * @template T
 * @param {string} msg
 * @param {T}      ctx
 * @return {() => Promise<T>} wrapped callback
 */
function whenFn(msg, ctx) {
	return () => whenImpl(msg, ctx);
}

/**
 * Returns a function that logs and passes context through
 */
export const when = Object.assign(whenImpl, {
	fn: whenFn,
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
