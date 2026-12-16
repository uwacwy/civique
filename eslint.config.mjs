import path from "node:path";
import { fileURLToPath } from "node:url";

import { FlatCompat } from "@eslint/eslintrc";
import js from "@eslint/js";
import prettier from "eslint-plugin-prettier";
import globals from "globals";

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const compat = new FlatCompat({
	baseDirectory: __dirname,
});

export default [
	{
		plugins: {
			prettier,
		},
	},
	{
		ignores: ["node_modules/**", "vendor/**", "dist/**", "src/**/*.min.css"],
	},
	js.configs.recommended,
	...compat.extends("plugin:@wordpress/eslint-plugin/recommended"),
	{
		files: ["*.mjs", "build/**/*.mjs"],
		languageOptions: {
			sourceType: "module",
			globals: { ...globals.node },
		},
		rules: {
			"no-console": ["off"],
		},
	},
	{
		files: ["src/**/*.js", "src/**/*.ts"],
		languageOptions: {
			sourceType: "module",
			globals: {
				...globals.browser,
				...globals.jquery,
				wp: "readonly",
			},
		},

		rules: {
			"prettier/prettier": ["warn"],
		},
	},
];
