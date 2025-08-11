<?php

namespace koinon\enums;

enum ConfigValues: int
{
    /* initialize global variable
       * if the value is set in the database, it will be overwritten
       * 0 => mandatory,
       * 1 => optional,
       * 2 => not requested
      */
    case NOT_REQUESTED = 2;
    case OPTIONAL = 1;
    case MANDATORY = 0;
}
