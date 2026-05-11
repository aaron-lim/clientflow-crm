import { describe, expect, it } from 'vitest';
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join } from 'node:path';

const modulesRoot = join(process.cwd(), 'resources/js/modules');
const forbiddenTags = /<\/?(div|form|input|select|textarea|table|thead|tbody|tr|td|th)\b/;
const forbiddenTailwindClasses = /class="[^"]*(rounded|border|bg-|text-|px-|py-|grid|flex|mt-|mb-|gap-|size-)/;

function vueFiles(directory) {
    return readdirSync(directory).flatMap((entry) => {
        const path = join(directory, entry);

        if (statSync(path).isDirectory()) {
            return vueFiles(path);
        }

        return path.endsWith('.vue') ? [path] : [];
    });
}

describe('module UI boundaries', () => {
    it('keeps raw UI primitives and visual styling out of module pages', () => {
        const violations = vueFiles(modulesRoot)
            .flatMap((path) => {
                const source = readFileSync(path, 'utf8');
                const fileViolations = [];

                if (forbiddenTags.test(source)) {
                    fileViolations.push(`${path} uses raw standard UI tags`);
                }

                if (forbiddenTailwindClasses.test(source)) {
                    fileViolations.push(`${path} owns visual Tailwind styling`);
                }

                return fileViolations;
            });

        expect(violations).toEqual([]);
    });
});
