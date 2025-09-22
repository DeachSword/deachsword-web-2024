<?php
namespace App\Libraries\DSCore;

enum RespCodeTable: int {
    case ILLEGAL_ARGUMENT = 0;
    case AUTHENTICATION_FAILED = 1;
    case DB_FAILED = 2;
    case INVALID_STATE = 3;
    case EXCESSIVE_ACCESS = 4;
    case NOT_FOUND = 5;
    case INVALID_LENGTH = 6;
    case NOT_AVAILABLE_USER = 7;
    case NOT_AUTHORIZED_DEVICE = 8;
    // case INVALID_MID                                           = 9;
    // case NOT_A_MEMBER                                          = 10;
    case INCOMPATIBLE_APP_VERSION = 11;
    case NOT_READY = 12;
    case NOT_AVAILABLE_SESSION = 13;
    case NOT_AUTHORIZED_SESSION = 14;
    case SYSTEM_ERROR = 15;
    case NO_AVAILABLE_VERIFICATION_METHOD = 16;
    case NOT_AUTHENTICATED = 17;
    case INVALID_IDENTITY_CREDENTIAL = 18;
    case NOT_AVAILABLE_IDENTITY_IDENTIFIER = 19;
    case INTERNAL_ERROR = 20;
}
