<?php

namespace koinon\projectstudies\models;

enum ProjectstudyGradeConfirmationStatus: int
{
    case NoConfirmation = 0;
    case FirstExaminerConfirmed = 1;
    case SecondExaminerConfirmed = 2;
}
