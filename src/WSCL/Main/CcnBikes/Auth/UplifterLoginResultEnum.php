<?php
declare(strict_types=1);
namespace WSCL\Main\CcnBikes\Auth;
enum UplifterLoginResultEnum
{
    case UnPwLoginSuccessful;
    case MfaVerificationNeded;
    case TooManyRequests;
    case LoginFailed;
}
