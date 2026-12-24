<?php

namespace Xolli\ModBisect\Support;

use App\Enums\SubuserPermission;
use App\Models\Server;
use App\Models\Subuser;
use App\Models\User;

/**
 * Subuser permissions of the plugin, in Server → Users next to the panel's own.
 * They add to the panel's file and power permissions: both are needed.
 * Server owners and admins who can update the server always pass.
 */
final class Permissions
{
    public const GROUP = 'mod-bisect';

    public const VIEW = 'mod-bisect.view';
    public const RUN = 'mod-bisect.run';
    public const DISABLE = 'mod-bisect.disable';

    public static function register(): void
    {
        Subuser::registerCustomPermissions(self::GROUP, ['view', 'run', 'disable'], 'mod-bisect::permissions', 'tabler-bug-off');
    }

    /** Open the page and follow hunts. */
    public static function canView(User $user, Server $server): bool
    {
        return $user->can(self::VIEW, $server) && $user->can(SubuserPermission::FileRead, $server);
    }

    /** Start, answer and stop hunts: they move mods and restart the server. */
    public static function canRun(User $user, Server $server): bool
    {
        return self::canView($user, $server)
            && $user->can(self::RUN, $server)
            && $user->can(SubuserPermission::FileUpdate, $server)
            && $user->can(SubuserPermission::FileCreate, $server)
            && $user->can(SubuserPermission::ControlStart, $server)
            && $user->can(SubuserPermission::ControlStop, $server);
    }

    /** Move the culprits found into a disabled folder. */
    public static function canDisable(User $user, Server $server): bool
    {
        return self::canRun($user, $server) && $user->can(self::DISABLE, $server);
    }
}
