<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\SpecService;
use Larapilot\Services\StoryBranchService;
use Larapilot\Support\LarapilotCommand;

class SpecBranchCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-branch
                            {code : Spec code}
                            {--land : Merge the story branch into its base instead (GITFLOW; under GITFLOW_PUSH the pull request does it)}
                            {--force : With --land, merge even though the branch holds the work of a story that is not approved yet}
                            {--sync : Also merge what the base gained since the branch left it (a pull request that no longer merges); git fetch first for what was merged on the forge}
                            {--no-checkout : Create the branch without switching to it}';

    protected $description = 'Put a story on its feature branch — from its release branch or develop, with the branches of the stories it is blocked by merged in — or land it';

    public function handle(SpecService $specs, StoryBranchService $branches): int
    {
        $code = (string) $this->argument('code');

        if ($specs->find($code) === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        if ((bool) $this->option('land')) {
            $landed = $branches->land($code, null, (bool) $this->option('force'));

            if (($landed['skipped'] ?? false) !== true && ($landed['landed'] ?? false) !== true && ! isset($landed['pending'])) {
                return $this->failure('E_PRECONDITION', (string) ($landed['reason'] ?? 'The story could not be merged.'), $this->exitForCode('E_PRECONDITION'), null, $landed);
            }

            return $this->success('spec_branch', ['code' => strtoupper($code), 'land' => $landed]);
        }

        $result = $branches->prepare($code, ! (bool) $this->option('no-checkout'), (bool) $this->option('sync'));

        if (($result['ok'] ?? false) !== true) {
            return $this->failure('E_PRECONDITION', (string) ($result['error'] ?? 'The story branch could not be prepared.'), $this->exitForCode('E_PRECONDITION'), null, $result);
        }

        return $this->success('spec_branch', ['code' => strtoupper($code), 'git' => $result]);
    }
}
