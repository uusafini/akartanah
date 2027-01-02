<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Pages\Dasar\LihatData;
use App\Filament\Resources\Employees\EmployeeResource;

class ViewEmployee extends LihatData
{
    protected static string $resource = EmployeeResource::class;
}
