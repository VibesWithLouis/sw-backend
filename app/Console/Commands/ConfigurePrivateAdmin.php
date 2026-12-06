<?php

namespace App\Console\Commands;

use App\Models\Users;
use App\Models\Avatars;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConfigurePrivateAdmin extends Command
{
    protected $signature = 'world:configure-admin {email} {--apply : Commit changes after confirmation}';
    protected $description = 'Configure an existing registered account on a private world';

    public function handle(): int
    {
        if (!app()->environment('local', 'testing') || getenv('PRIVATE_WORLD_ADMIN_ENABLED') !== '1') {
            $this->error('Requires a local or testing environment and PRIVATE_WORLD_ADMIN_ENABLED=1.');
            return self::FAILURE;
        }

        $email = $this->argument('email');
        $user = Users::query()->where('email', $email)->sole();
        $avatar = Avatars::query()->where('owner_id', $user->getKey())
            ->where('firstName', 'Louis')->where('lastName', 'Smallworlds')->sole();

        $this->info('Target avatar: '.$avatar->avatar_id);
        $this->info('Proposed: group 1, citizen level 5000, gold and tokens 350000000 each.');
        if (!$this->option('apply')) {
            $this->info('Dry run only. No changes made.');
            return self::SUCCESS;
        }
        if (!$this->confirm('Apply to this private-world account?')) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($user) {
            $target = Users::query()->whereKey($user->getKey())->lockForUpdate()->sole();
            $target->forceFill([
                'primaryGroupId' => 1,
                'citizenLevel' => 5000,
                'goldBalance' => 350000000,
                'tokenBalance' => 350000000,
            ]);
            if (!$target->save()) {
                throw new \RuntimeException('Account update failed.');
            }
            $target->refresh();
            foreach (['primaryGroupId'=>1,'citizenLevel'=>5000,'goldBalance'=>350000000,'tokenBalance'=>350000000] as $field => $value) {
                if ((int) $target->$field !== $value) {
                    throw new \RuntimeException('Unexpected stored value: '.$field);
                }
            }
        });
        $this->info('Account settings updated. Skills and inventory are not modified.');
        return self::SUCCESS;
    }
}
