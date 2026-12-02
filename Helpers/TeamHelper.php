<?php

namespace Modules\CustomTeams\Helpers;

use App\Conversation;

class TeamHelper
{
    public static function getStoragePath()
    {
        return storage_path('app/customteams.json');
    }

    public static function getTeams()
    {
        $path = self::getStoragePath();
        if (!file_exists($path)) {
            return [];
        }
        $data = json_decode(file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    public static function saveTeams(array $teams)
    {
        file_put_contents(self::getStoragePath(), json_encode(array_values($teams), JSON_PRETTY_PRINT));
    }

    public static function getTeamUserIds($teamId)
    {
        foreach (self::getTeams() as $team) {
            if ((string) ($team['id'] ?? '') === (string) $teamId) {
                return array_map('intval', $team['user_ids'] ?? []);
            }
        }
        return [];
    }

    public static function getLeastBusyUserInTeam($teamId, $mailboxId = null)
    {
        $userIds = self::getTeamUserIds($teamId);
        if (empty($userIds)) {
            return null;
        }

        $bestUserId = $userIds[0];
        $lowestCount = PHP_INT_MAX;

        foreach ($userIds as $uid) {
            $query = Conversation::where('user_id', $uid)
                ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING]);

            if ($mailboxId !== null && $mailboxId !== '') {
                $query->where('mailbox_id', (int) $mailboxId);
            }

            $count = $query->count();
            if ($count < $lowestCount) {
                $lowestCount = $count;
                $bestUserId = $uid;
            }
        }

        return $bestUserId;
    }
}
