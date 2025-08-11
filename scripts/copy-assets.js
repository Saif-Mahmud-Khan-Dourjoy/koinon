#!/usr/bin/env node

const { execSync } = require("child_process");
const fs = require("fs");

const nodeAssets = [
  ["node_modules/jquery/dist/jquery.min.js", "assets/js/"],
  ["node_modules/bootstrap/dist/js/bootstrap.bundle.min.js", "assets/js/"],
  ["node_modules/jquery-ui-dist/jquery-ui.min.js", "assets/js/"],
  ["node_modules/select2/dist/js/select2.min.js", "assets/js/"],
  ["node_modules/selectize/dist/js/selectize.min.js", "assets/js/"],
  ["node_modules/tablesorter/dist/js/jquery.tablesorter.min.js", "assets/js/"],
];

console.log("Copying JavaScript assets...");

if (!fs.existsSync("assets/js")) {
  fs.mkdirSync("assets/js", { recursive: true });
}

nodeAssets.forEach(([source, dest]) => {
  try {
    const command = `copyfiles -f "${source}" "${dest}"`;
    execSync(command, { stdio: "inherit" });
    console.log(`✓ Copied ${source.split("/").pop()} → ${dest}`);
  } catch (error) {
    console.error(`✗ Failed to copy ${source}: ${error.message}`);
    process.exit(1);
  }
});

try {
  const command = `copyfiles -f "js-src/*.js" "assets/js/"`;
  execSync(command, { stdio: "inherit" });
  const customFiles = fs
    .readdirSync("js-src")
    .filter((file) => file.endsWith(".js"));
  console.log(`✓ Copied ${customFiles.length} custom files from js-src/`);
} catch (error) {
  console.error(`✗ Failed to copy custom assets: ${error.message}`);
  process.exit(1);
}

console.log(
  `\nBuild complete: ${nodeAssets.length} dependencies + custom files copied!`,
);
