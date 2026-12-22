Release a new version of the library, from the documentation update to the publication. The version is passed as argument: $ARGUMENTS. If no version is provided, ask the user for it. Never guess the version.

Running this command is the user's approval to commit and push on `master`, create the tag and the GitHub release, and push the Docker image. Do everything without asking for confirmation. If a step fails, stop there, do not execute the next ones, and report what is already published and what remains to be done. Never move or delete a tag which is already pushed, never force push `master`.

## Checks

Execute these checks before any modification, and stop if one of them fails:

- The version has the format `X.Y.Z`, without `v` prefix, and is greater than the latest tag
- The current branch is `master`, the working tree is clean, and after `git fetch origin --tags` `master` is identical to `origin/master` (if it is only behind, execute `git pull --ff-only`)
- The tag does not exist, locally or on GitHub
- `gh auth status` succeeds
- Docker is running and logged in to Docker Hub (`https://index.docker.io/v1/` is in `auths` or `credHelpers` of `~/.docker/config.json`, or a `credsStore` lists it). Never display the content of this file. If not logged in, ask the user to execute `! docker login`

## Update files

1. Update `README.md`:
   - Replace the version badge: `version-<OLD>-green.svg` becomes `version-<NEW>-green.svg`
   - Replace the badge link: `tree/<OLD>` becomes `tree/<NEW>`
   - Update the code lines badge: count all lines in the repository excluding `var/` and `vendor/` directories (use `find . -type f -not -path './var/*' -not -path './vendor/*' | xargs wc -l`), then replace `code%20lines-<OLD_COUNT>-green.svg` with `code%20lines-<NEW_COUNT>-green.svg`. Format the count with "," as thousands separator (for example `14,808`)

2. Update `documentation/changelog.md`:
   - If released tags have no section (compare `git tag` with the sections, from the most recent section), add the missing ones first, below `### master`, with the same title format. Write their content from `git log` and `git diff` between the two tags, and move there the entries of `### master` which were already released in these tags
   - Find the `### master` section at the top of the file
   - If it is empty, write its content from the commits since the latest tag
   - Rename it to `### [<NEW>](../../../compare/<PREVIOUS>...<NEW>)` where `<PREVIOUS>` is the version from the next section below (the most recent released version)
   - Add a new empty `### master` section at the very top of the file, above the newly renamed section

3. Update version in `documentation/circleci.md`:
   - Replace all occurrences of `steevanb/php-code-sniffs:<OLD>` with `steevanb/php-code-sniffs:<NEW>`

4. Update version in `documentation/dependency.md`:
   - Replace `steevanb/php-code-sniffs ^<OLD_MAJOR>.<OLD_MINOR>` with `steevanb/php-code-sniffs ^<NEW_MAJOR>.<NEW_MINOR>`

5. Update version in `documentation/docker.md`:
   - Replace all occurrences of `steevanb/php-code-sniffs:<OLD>` with `steevanb/php-code-sniffs:<NEW>`

6. Update the sniff list in `documentation/sniffs.md`:
   - In the `## steevanb/php-code-sniffer` section, regenerate the table of custom sniffs
   - Scan all `*Sniff.php` files in `src/Steevanb/Sniffs/` to build the list
   - Each sniff name follows the format `Steevanb.<Category>.<Name>` where `<Category>` is the subdirectory name and `<Name>` is the class name without the `Sniff` suffix
   - Each row links to the sniff source on GitHub: `[Steevanb.<Category>.<Name>](https://github.com/steevanb/php-code-sniffs/blob/master/src/Steevanb/Sniffs/<Category>/<Name>Sniff.php)`
   - Sort sniffs alphabetically
   - Do not modify the `## PHPCSStandards/PHP_CodeSniffer` section

In these steps, `<OLD>` is the version currently written in the file, which can be older than the latest tag.

## Validate

1. Execute `bin/ci/env`, then `bin/ci/validate --theme=summary -v`. If it fails, stop and report the errors
2. Read `git diff` and verify that only the files listed above are modified

## Publish

Execute these steps in this order, as each one depends on the previous one:

1. Commit the modified files on `master` with the message `Prepare <NEW>`, then `git push origin master`
2. Wait for the `CI` workflow of this commit: find the run with `gh run list --workflow=ci.yml --commit=<SHA>` (it can take a few seconds to appear), then `gh run watch <RUN_ID> --exit-status`. If it fails, stop: do not create the tag
3. Create the lightweight tag on this commit and push it: `git tag <NEW> <SHA>`, then `git push origin <NEW>`
4. Create the GitHub release: `gh release create <NEW> --verify-tag --title <NEW> --notes "https://github.com/steevanb/php-code-sniffs/blob/<NEW>/documentation/changelog.md"`
5. Build and push the Docker image: `bin/release/docker <NEW> --refresh --push`. The tag must already be on GitHub, because the Dockerfile clones it

## Verify

- Packagist: `https://repo.packagist.org/p2/steevanb/php-code-sniffs.json` contains the version. It is updated automatically, retry for a few minutes if needed
- Docker Hub: `https://hub.docker.com/v2/repositories/steevanb/php-code-sniffs/tags/<NEW>` exists

Finally, report the files modified, the links to the GitHub release, Packagist and Docker Hub, and anything which failed or could not be verified.
