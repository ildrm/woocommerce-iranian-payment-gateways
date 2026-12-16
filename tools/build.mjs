import { createHash } from 'node:crypto';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';

const root = new URL('../', import.meta.url);
const assets = { admin: ['media-editor'], blocks: ['wc-blocks-registry', 'wc-settings', 'wp-element'] };
mkdirSync(new URL('build/', root), { recursive: true });
for (const [name, dependencies] of Object.entries(assets)) {
    const script = readFileSync(new URL('resources/js/' + name + '.js', root));
    const version = createHash('sha256').update(script).digest('hex').slice(0, 20);
    writeFileSync(new URL('build/' + name + '.js', root), script);
    writeFileSync(new URL('build/' + name + '.asset.php', root),
        "<?php\n\nreturn ['dependencies' => ['" + dependencies.join("', '") + "'], 'version' => '" + version + "'];\n");
}
