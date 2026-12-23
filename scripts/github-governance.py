"""Apply or verify the repository's GitHub branch/environment configuration.

Uses the existing Git credential manager; never prints or stores its credential.
This script is not part of application startup or CI.
"""

import argparse
import json
from pathlib import Path
import subprocess
import urllib.error
import urllib.request


ROOT = Path(__file__).resolve().parent.parent
REPOSITORY = 'vcofref/fenrir-babyshower'
PROFILES = {'dev': 'local', 'qa': 'qa', 'main': 'production'}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--apply', action='store_true', help='Apply the versioned configuration')
    args = parser.parse_args()
    remote = subprocess.check_output(['git', 'remote', 'get-url', 'origin'], cwd=ROOT, text=True).strip()
    if remote != 'https://github.com/' + REPOSITORY + '.git':
        raise SystemExit('Unexpected origin. Refusing to configure a different repository.')

    result = subprocess.run(
        ['git', '-c', 'credential.interactive=false', 'credential', 'fill'],
        input='protocol=https\nhost=github.com\n\n',
        cwd=ROOT, text=True, capture_output=True,
    )
    credential = dict(line.split('=', 1) for line in result.stdout.splitlines() if '=' in line)
    if result.returncode or not credential.get('password'):
        raise SystemExit('GitHub authentication unavailable in the Git credential manager.')

    def api(path, method='GET', payload=None):
        request = urllib.request.Request(
            'https://api.github.com/repos/' + REPOSITORY + path,
            method=method,
            data=None if payload is None else json.dumps(payload).encode(),
            headers={
                'Authorization': 'Bearer ' + credential['password'],
                'Accept': 'application/vnd.github+json',
                'Content-Type': 'application/json',
                'X-GitHub-Api-Version': '2022-11-28',
            },
        )
        try:
            with urllib.request.urlopen(request, timeout=30) as response:
                body = response.read()
                return json.loads(body) if body else None
        except urllib.error.HTTPError as error:
            message = json.loads(error.read()).get('message', 'GitHub API error')
            raise SystemExit(f'{method} {path}: HTTP {error.code}: {message}') from None

    desired = json.loads((ROOT / '.github/branch-protection.json').read_text())
    if args.apply:
        for branch in ['qa', 'main']:
            api('/branches/' + branch + '/protection', 'PUT', desired)
        for branch, app_env in PROFILES.items():
            path = '/environments/' + branch
            api(path, 'PUT', {'deployment_branch_policy': {
                'protected_branches': False, 'custom_branch_policies': True,
            }})
            policies = api(path + '/deployment-branch-policies')['branch_policies']
            if not any(policy['name'] == branch and policy.get('type', 'branch') == 'branch' for policy in policies):
                api(path + '/deployment-branch-policies', 'POST', {'name': branch, 'type': 'branch'})
            existing_variables = {value['name'] for value in api(path + '/variables')['variables']}
            for name, value in {'DEPLOY_ENV': branch, 'APP_ENV': app_env}.items():
                if name in existing_variables:
                    api(path + '/variables/' + name, 'PATCH', {'name': name, 'value': value})
                else:
                    api(path + '/variables', 'POST', {'name': name, 'value': value})

    for branch in ['qa', 'main']:
        actual = api('/branches/' + branch + '/protection')
        actual_checks = {(check['context'], check['app_id']) for check in actual['required_status_checks']['checks']}
        wanted_checks = {(check['context'], check['app_id']) for check in desired['required_status_checks']['checks']}
        correct = (
            wanted_checks <= actual_checks
            and actual['required_status_checks']['strict']
            and actual['enforce_admins']['enabled']
            and actual.get('required_pull_request_reviews') is not None
            and actual['required_pull_request_reviews']['required_approving_review_count'] == 0
            and actual['required_conversation_resolution']['enabled']
            and not actual['allow_force_pushes']['enabled']
            and not actual['allow_deletions']['enabled']
        )
        if not correct:
            raise SystemExit('Branch protection mismatch: ' + branch)
        print(branch + ': required PR/checks, admins enforced, no force-push/deletion: OK')

    for branch, app_env in PROFILES.items():
        path = '/environments/' + branch
        environment = api(path)
        policies = api(path + '/deployment-branch-policies')['branch_policies']
        variables = {value['name']: value['value'] for value in api(path + '/variables')['variables']}
        correct = (
            environment['deployment_branch_policy']['custom_branch_policies']
            and len(policies) == 1
            and policies[0]['name'] == branch
            and policies[0].get('type', 'branch') == 'branch'
            and variables.get('DEPLOY_ENV') == branch
            and variables.get('APP_ENV') == app_env
        )
        if not correct:
            raise SystemExit('GitHub environment mismatch: ' + branch)
        print(branch + ': environment branch policy and variables: OK')


if __name__ == '__main__':
    main()
