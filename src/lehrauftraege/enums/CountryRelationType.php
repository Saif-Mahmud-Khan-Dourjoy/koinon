<?php

namespace koinon\lehrauftraege\enums;

enum CountryRelationType: string
{
    case CURRENT_CITIZENSHIP = 'C';
    case FORMER_CITIZENSHIP = 'F';
    case PHONE = 'P';
    case RESIDENCE = 'R';

}
