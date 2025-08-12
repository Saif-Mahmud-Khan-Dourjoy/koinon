import js from "@eslint/js";
import globals from "globals";
import {defineConfig} from "eslint/config";
import fs from "fs";
import subProcess from 'child_process';

const pkg = JSON.parse(
    fs.readFileSync(new URL("./package.json", import.meta.url), "utf8"),
);

const php_plugin = {
    meta: {
        name: 'eslint-plugin-koinon',
        version: pkg.version,
        namespace: 'koinon',
    },
    configs: {},
    rules: {},
    processors: {
        "php-parsing": {
            meta: {
                name: 'php-parsing',
                version: pkg.version,
            },
            preprocess(text) {
                const process = subProcess.spawnSync('php', ['parse.php'], {
                    input: text,
                });
                const ast = JSON.parse(process.stdout.toString());

                function extract(node, result = []) {
                    if (Array.isArray(node)) {
                        for (const child of node) {
                            extract(child, result);
                        }
                    } else if (typeof node === 'object') {
                        if (node === null || node.nodeType === undefined) {
                            return result;
                        }
                        if (node.nodeType === 'Scalar_String' || node.nodeType === 'Scalar_InterpolatedString') {
                            result.push(node);
                        }
                        for (const key in node) {
                            extract(node[key], result);
                        }
                    }
                    return result;
                }

                const processed_text = extract(ast).map((item) => {
                    if (item.nodeType === 'Scalar_String') {
                        return {text: item.value, start_line: item.attributes.startLine};
                    } else if (item.nodeType === 'Scalar_InterpolatedString') {
                        let value = "";
                        item.parts.reduce((value, part) => {
                            if (part.nodeType === 'InterpolatedStringPart') {
                                return value + part.value;
                            }
                            if (part.nodeType === 'Expr_Variable') {
                                return value + 'PHP_VARIABLE_' + part.name;
                            }
                            if (part.nodeType === 'Expr_PropertyFetch') {
                                return value + 'PHP_PROPERTY_' + part.name;
                            }
                            if (part.nodeType === 'Expr_MethodCall') {
                                return value + 'PHP_METHOD_' + part.name;
                            }
                            if (part.nodeType === 'Expr_ArrayDimFetch') {
                                return value + 'PHP_ARRAY_FETCH_' + part.name;
                            }
                            console.warn('Unknown Interpolated String element', part.nodeType, 'in', item);
                            return value;
                        }, "");
                        return {text: value, start_line: item.attributes.startLine};
                    }
                    console.warn('Unknown String part', item);
                    return null;
                }).map((part) => {
                        return {
                            matches: [...part.text.matchAll(/<script\s*>(?<code>[\s\S]*?)<\/script>/gimu)],
                            start_line: part.start_line
                        };
                    }
                ).reduce((codelines, part) => {
                        for (const match of part.matches) {
                            codelines.push({
                                line: part.start_line + (match.input.substring(0, match.index).match(/\n/g) || []).length,
                                text: match.groups.code,
                            });
                        }
                        return codelines;
                    },
                    []
                ).reduce((total, codeline) => {
                    const lines_in_total = (total.match(/\n/g) || []).length;
                    const lines_to_add = Math.max(0, codeline.line - lines_in_total - 1);
                    for (let i = 0; i < lines_to_add; i++) {
                        total += "\n";
                    }
                    total += codeline.text;
                    return total;
                }, "");
                return [processed_text];
            },
            postprocess(messages) {
                return [].concat(...messages);
            }
        }
    }
}

export default defineConfig([
    {
        files: ["**/*.{js,mjs,cjs}"],
        plugins: {js},
        extends: ["js/recommended"],
        languageOptions: {
            sourceType: "module",
            globals: {
                ...globals.jquery,
                ...globals.browser,
            },

        },
    },
    {
        files: ["**/*.php"],
        plugins: {
            php_plugin,
            js
        },
        processor: php_plugin.processors['php-parsing'],
        extends: [
            "js/all"
        ],
        rules: {
            "no-invalid-this": "off",
            "no-magic-numbers": "off",
            "one-var": "off",
        },
        languageOptions: {
            sourceType: "module",
            globals: {
                ...globals.jquery,
                ...globals.browser,
            },
        },
    },
]);
