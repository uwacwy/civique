import * as esbuild from "esbuild";

import { base } from "./esbuild.base.mjs";
import { packages } from "./build/packages.mjs";
import { syncUpdater } from "./build/helpers/sync-updater.mjs";

// recompile the SCSS/TS files in place on change so the packages can be
// mounted straight into a local WordPress install

syncUpdater();

const contexts = await Promise.all(
	Object.values(packages).map((p) =>
		esbuild.context({
			...base,
			entryPoints: p.entryPoints,
			outdir: `src/${p.kind}s/${p.slug}`,
			write: true,
			minify: false,
			sourcemap: true,
			assetNames: "assets/[name]",
		})
	)
);

await Promise.all(contexts.map((ctx) => ctx.watch()));

console.log("Watching for changes...");

// catch ctrl+c and dispose of the contexts
process.on("SIGINT", async () => {
	console.log("Stopping watch...");
	await Promise.all(contexts.map((ctx) => ctx.dispose()));
	console.log("Goodbye!");
	process.exit(0);
});
