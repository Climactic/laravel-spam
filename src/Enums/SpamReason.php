<?php

namespace Climactic\Spam\Enums;

enum SpamReason: string
{
    case Clean = 'clean';
    case InvalidEmail = 'invalid_email';
    case BlockedDomain = 'blocked_domain';
    case BlockedTld = 'blocked_tld';
    case Disposable = 'disposable';
    case StopForumSpam = 'stopforumspam';
}
