<?php

namespace App\Models\Scopes;

use App\Services\AcademicCalendarService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AcademicYearScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $calendarService = app(AcademicCalendarService::class);
        $currentYear = $calendarService->getCurrentYear();

        if ($currentYear) {
            $builder->where($model->getTable() . '.academic_year_id', $currentYear->id);
        }
    }
}
