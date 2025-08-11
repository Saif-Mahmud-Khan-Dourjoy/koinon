<?php

namespace koinon\models\common\cooperation;

class CompanyCooperation
{
    public function __construct(
        public string         $company_name,
        public CompanyOperate $company_operate,
        public CompanyType    $company_type,
    ) {

    }
}
