import { readFileSync } from 'node:fs';

if (process.env.GITHUB_EVENT_NAME !== 'pull_request') {
    console.log('No pull request promotion to validate.');
    process.exit(0);
}

const { pull_request: pr } = JSON.parse(readFileSync(process.env.GITHUB_EVENT_PATH, 'utf8'));
const source = pr.head.ref;
const target = pr.base.ref;
const sameRepository = pr.head.repo?.full_name === pr.base.repo.full_name;
let allowed = true;

if (target === 'main') {
    allowed = sameRepository && (source === 'qa' || source.startsWith('hotfix/'));
} else if (target === 'qa') {
    allowed = sameRepository && (source === 'dev' || source === 'main');
}

if (!allowed) {
    console.error(`Promotion rejected: ${source} -> ${target}. Main accepts qa/hotfix/*; qa accepts dev/main.`);
    process.exit(1);
}

console.log(`Promotion allowed: ${source} -> ${target}`);
