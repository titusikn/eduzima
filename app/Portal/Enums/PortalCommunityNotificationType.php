<?php

namespace App\Portal\Enums;

enum PortalCommunityNotificationType: string
{
    case PostLiked = 'post_liked';
    case CommentReceived = 'comment_received';
    case ReplyReceived = 'reply_received';
    case PostShared = 'post_shared';
    case ReportReceived = 'report_received';
    case UserSuspended = 'user_suspended';
    case PostRemoved = 'post_removed';
    case GroupInvite = 'group_invite';
    case GroupJoin = 'group_join';
    case GroupResourceAdded = 'group_resource_added';
    case Announcement = 'announcement';

    public function label(): string
    {
        return match ($this) {
            self::PostLiked => 'Post liked',
            self::CommentReceived => 'New comment',
            self::ReplyReceived => 'New reply',
            self::PostShared => 'Post shared',
            self::ReportReceived => 'Content reported',
            self::UserSuspended => 'Account suspended',
            self::PostRemoved => 'Post removed',
            self::GroupInvite => 'Group invitation',
            self::GroupJoin => 'Group activity',
            self::GroupResourceAdded => 'New group resource',
            self::Announcement => 'Announcement',
        };
    }
}
