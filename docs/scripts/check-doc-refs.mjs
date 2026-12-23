import fs from 'node:fs';

const files = process.argv.slice(2);
if (files.length === 0) files.push('docs/srs.md', 'docs/sdd.md');

const docs = files.map((file) => ({ file, lines: fs.readFileSync(file, 'utf8').split(/\r?\n/) }));
const definitions = new Set();
const sections = new Set();

for (const { lines } of docs) {
  for (const line of lines) {
    const heading = line.match(/^#{2,6}\s+(\d+(?:\.\d+)*)(?:\.|\s)/);
    if (heading) sections.add(heading[1]);

    if (line.startsWith('|')) {
      const first = line.split('|')[1]?.trim();
      if (first && /^(?:(?:FR|NFR)-[A-Z]+-\d{2,}|(?:BR|TBD)-\d{2,}|E\d+)$/.test(first)) {
        definitions.add(first);
      }
    }

    const ac = line.match(/^\*\*(AC-\d+)/);
    if (ac) definitions.add(ac[1]);

    if (/ditutup/.test(line)) {
      for (const match of line.matchAll(/\bTBD-\d{2,}\b/g)) definitions.add(match[0]);
    }
  }
}

const errors = [];
const idPattern = /\b((?:FR|NFR)-[A-Z]+-|BR-|AC-|TBD-|E)(\d{2,})((?:[–-]\d{2,}|\/\d{2,})*)/g;
const sectionPattern = /§\s?(\d+(?:\.\d+)*)/g;

function formatId(prefix, number, width) {
  return `${prefix}${String(number).padStart(width, '0')}`;
}

function expandTail(prefix, startText, tail) {
  const width = startText.length;
  let current = Number(startText);
  const ids = [formatId(prefix, current, width)];

  for (const token of tail.matchAll(/([–-]|\/)(\d{2,})/g)) {
    const separator = token[1];
    const number = Number(token[2]);
    if (separator === '/') {
      ids.push(formatId(prefix, number, width));
      current = number;
      continue;
    }

    if (prefix === 'E') {
      ids.push(formatId(prefix, number, width));
      continue;
    }

    for (let n = current + 1; n <= number; n++) ids.push(formatId(prefix, n, width));
    current = number;
  }

  return ids;
}

for (const { file, lines } of docs) {
  lines.forEach((line, index) => {
    for (const match of line.matchAll(idPattern)) {
      const [, prefix, startText, tail] = match;
      const ids = expandTail(prefix, startText, tail);
      for (const id of ids) {
        if (!definitions.has(id)) errors.push(`${file}:${index + 1}: undefined ID ${id} (from ${match[0]})`);
      }
    }

    for (const match of line.matchAll(sectionPattern)) {
      const section = match[1];
      if (!sections.has(section)) errors.push(`${file}:${index + 1}: undefined section §${section}`);
    }
  });
}

if (errors.length > 0) {
  console.error(`Document reference check failed (${errors.length}):`);
  for (const error of errors) console.error(`- ${error}`);
  process.exit(1);
}

console.log(`Document reference check passed (${definitions.size} IDs, ${sections.size} sections).`);
