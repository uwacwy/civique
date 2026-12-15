// @ts-check
import fs from "node:fs";
import { fileURLToPath } from "node:url";
import { updaterSource, updaterTargets } from "../packages.mjs";

/**
 * Copies the shared GitHub updater into every package so each zip is
 * self-contained. With `check`, fails instead of copying when copies drift.
 * @param {{check?: boolean}} options
 */
export const syncUpdater = ({ check = false } = {}) => {
	const source = fs.readFileSync(updaterSource, "utf8");
	const stale = [];

	for (const target of updaterTargets) {
		const path = fileURLToPath(target);
		const current = fs.existsSync(path)
			? fs.readFileSync(path, "utf8")
			: null;
		if (current === source) {
			continue;
		}
		if (check) {
			stale.push(path);
		} else {
			fs.mkdirSync(new URL("./", target), { recursive: true });
			fs.writeFileSync(path, source);
			console.log(`[sync-updater] updated ${path}`);
		}
	}

	if (stale.length) {
		console.error(
			`Updater copies are out of date; run "npm run sync:updater":\n${stale.join("\n")}`
		);
		process.exit(1);
	}
};

if (process.argv[1] === fileURLToPath(import.meta.url)) {
	syncUpdater({ check: process.argv.includes("--check") });
}
